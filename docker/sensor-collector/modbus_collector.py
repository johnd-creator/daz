#!/usr/bin/env python3
"""
Modbus Sensor Collector for DAZ
Membaca data dari sensor Beijer BoX2Base via Modbus TCP
dan menyimpan ke PostgreSQL qdb.data_realtime
"""

import logging
import json
import os
import signal
import sys
import time
from datetime import datetime
from pathlib import Path
from typing import Dict, List, Optional, Any
from urllib import request as urllib_request
from urllib.error import URLError, HTTPError

import yaml
from pymodbus.client.sync import ModbusTcpClient
from pymodbus.exceptions import ModbusException
import psycopg2
from psycopg2.extras import RealDictCursor
from psycopg2.extensions import ISOLATION_LEVEL_AUTOCOMMIT


class ModbusCollector:
    """Main collector class"""

    def __init__(self, config_file: str = 'config.yaml'):
        self.config = self._load_config(config_file)
        self.running = True
        self.modbus_client = None
        self.db_conn = None

        # Setup logging
        self._setup_logging()

        # Setup signal handlers for graceful shutdown
        signal.signal(signal.SIGINT, self._signal_handler)
        signal.signal(signal.SIGTERM, self._signal_handler)

        # Connect to databases
        self._connect_modbus()
        self._connect_postgres()

        self.logger.info("ModbusCollector initialized successfully")

    def _load_config(self, config_file: str) -> Dict:
        """Load configuration from YAML file"""
        try:
            with open(config_file, 'r') as f:
                config = yaml.safe_load(f)
            config.setdefault('app', {})
            config['app']['normalize_api_url'] = os.getenv(
                'NORMALIZE_API_URL',
                config['app'].get('normalize_api_url', 'http://localhost:8081/api/v1/collector/transform-batch')
            )
            config['app']['timeout'] = int(os.getenv(
                'APP_API_TIMEOUT',
                str(config['app'].get('timeout', 5))
            ))
            return config
        except Exception as e:
            print(f"Error loading config: {e}")
            sys.exit(1)

    def _setup_logging(self):
        """Setup logging with rotation"""
        log_file = self.config['collector']['log_file']
        log_level = self.config['collector']['log_level']

        # Create logs directory if not exists
        Path(log_file).parent.mkdir(parents=True, exist_ok=True)

        # Configure logging
        logging.basicConfig(
            level=getattr(logging, log_level),
            format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
            handlers=[
                logging.FileHandler(log_file),
                logging.StreamHandler(sys.stdout)
            ]
        )
        self.logger = logging.getLogger(__name__)

    def _signal_handler(self, signum, frame):
        """Handle shutdown signals gracefully"""
        self.logger.info(f"Received signal {signum}, shutting down...")
        self.running = False

    def _connect_modbus(self):
        """Connect to Modbus TCP sensor"""
        sensor_config = self.config['sensor']
        self.logger.info(f"Connecting to Modbus sensor at {sensor_config['ip']}:{sensor_config['port']}")

        for attempt in range(sensor_config['retry_attempts']):
            try:
                self.modbus_client = ModbusTcpClient(
                    host=sensor_config['ip'],
                    port=sensor_config['port'],
                    timeout=sensor_config['timeout']
                )

                if self.modbus_client.connect():
                    self.logger.info("Connected to Modbus sensor successfully")
                    return
                else:
                    raise ModbusException("Connection failed")

            except Exception as e:
                self.logger.warning(f"Modbus connection attempt {attempt + 1} failed: {e}")
                if attempt < sensor_config['retry_attempts'] - 1:
                    time.sleep(sensor_config['retry_delay'])
                else:
                    self.logger.error("Failed to connect to Modbus sensor after all retries")
                    raise

    def _connect_postgres(self):
        """Connect to PostgreSQL database"""
        db_config = self.config['database']
        self.logger.info(f"Connecting to PostgreSQL at {db_config['host']}:{db_config['port']}")

        try:
            self.db_conn = psycopg2.connect(
                host=db_config['host'],
                port=db_config['port'],
                database=db_config['database'],
                user=db_config['user'],
                password=db_config['password'],
                cursor_factory=RealDictCursor
            )
            self.db_conn.set_isolation_level(ISOLATION_LEVEL_AUTOCOMMIT)
            self.logger.info("Connected to PostgreSQL successfully")
        except Exception as e:
            self.logger.error(f"Failed to connect to PostgreSQL: {e}")
            raise

    def read_parameter(self, param_config: Dict) -> Optional[float]:
        """Read a single parameter from Modbus sensor"""
        try:
            # Read HOLDING register (function 0x03)
            # Modbus holding register addressing: register is direct address (3100-3150)
            register_address = param_config['register']  # Use address directly, no offset

            response = self.modbus_client.read_holding_registers(
                address=register_address,
                count=2,  # FLOAT = 2 registers (32-bit),
                unit=self.config['sensor']['unit_id']
            )

            if response.isError():
                self.logger.error(f"Error reading {param_config['code']}: {response}")
                return None

            # Convert 2 registers to float (IEEE 754)
            # Register values: [high_word, low_word]
            import struct
            value_int = (response.registers[0] << 16) | response.registers[1]
            value = struct.unpack('>f', struct.pack('>I', value_int))[0]

            # Apply scaling if needed
            if 'scale' in param_config:
                value = value * param_config['scale']

            return value

        except Exception as e:
            self.logger.error(f"Exception reading {param_config['code']}: {e}")
            return None

    def transform_batch(self, readings: Dict[str, float], waktu: datetime) -> Dict[str, Dict[str, Any]]:
        """Transform raw sensor readings via Laravel pipeline before storing to qdb"""
        api_url = self.config['app']['normalize_api_url']
        timeout = self.config['app']['timeout']
        payload = {
            'stack_id': self.config['collector']['stack_id'],
            'waktu': waktu.isoformat(),
            'readings': readings,
        }

        request = urllib_request.Request(
            api_url,
            data=json.dumps(payload).encode('utf-8'),
            headers={'Content-Type': 'application/json'},
            method='POST',
        )

        try:
            with urllib_request.urlopen(request, timeout=timeout) as response:
                body = json.loads(response.read().decode('utf-8'))

            if not body.get('success'):
                raise RuntimeError(body.get('message', 'Normalize API returned unsuccessful response'))

            return body.get('data', {})
        except (HTTPError, URLError, TimeoutError, RuntimeError, json.JSONDecodeError) as error:
            self.logger.error(f"Normalize API request failed: {error}")
            return {
                code: {
                    'value': value,
                    'value_normalisasi': None,
                    'value_correction': None,
                    'value_final': None,
                    'transformation_status': 'failed',
                    'waktu': waktu.strftime('%Y-%m-%d %H:%M:%S'),
                }
                for code, value in readings.items()
            }

    def save_batch_to_database(self, transformed_readings: Dict[str, Dict[str, Any]], waktu: datetime):
        """Save transformed parameter batch to database"""
        try:
            cursor = self.db_conn.cursor()
            stack_id = self.config['collector']['stack_id']
            sql = """
                INSERT INTO data_realtime (
                    parameter_code, stack_id,
                    value, value_normalisasi, value_correction, value_final, transformation_status,
                    waktu
                ) VALUES (%s, %s, %s, %s, %s, %s, %s, %s)
            """
            rows = []

            for param_code, values in transformed_readings.items():
                rows.append((
                    param_code,
                    stack_id,
                    float(values.get('value', 0.0)),
                    None if values.get('value_normalisasi') is None else float(values.get('value_normalisasi')),
                    None if values.get('value_correction') is None else float(values.get('value_correction')),
                    None if values.get('value_final') is None else float(values.get('value_final')),
                    values.get('transformation_status', 'ok'),
                    waktu,
                ))

            cursor.executemany(sql, rows)
            self.logger.debug(f"Saved {len(rows)} transformed readings to database")

        except Exception as e:
            self.logger.error(f"Failed to save transformed batch to database: {e}")

    def collect_data(self):
        """Collect data from all parameters"""
        self.logger.info("Starting data collection cycle...")
        readings: Dict[str, float] = {}
        waktu = datetime.now()

        for param in self.config['parameters']:
            try:
                # Read from sensor
                value = self.read_parameter(param)

                if value is None:
                    # Sensor error, save 0
                    self.logger.warning(f"Failed to read {param['code']}, saving 0")
                    value = 0.0

                # Save to database
                readings[param['code']] = value

            except Exception as e:
                self.logger.error(f"Error processing {param['code']}: {e}")
                readings[param['code']] = 0.0

        transformed = self.transform_batch(readings, waktu)
        self.save_batch_to_database(transformed, waktu)

        self.logger.info("Data collection cycle completed")

    def run(self):
        """Main run loop"""
        self.logger.info("Starting ModbusCollector main loop...")

        interval = self.config['collector']['interval_seconds']

        while self.running:
            try:
                # Check connections (pymodbus 2.x uses socket attribute)
                if self.modbus_client.socket is None:
                    self.logger.warning("Modbus disconnected, reconnecting...")
                    self._connect_modbus()

                if self.db_conn.closed:
                    self.logger.warning("PostgreSQL disconnected, reconnecting...")
                    self._connect_postgres()

                # Collect data
                self.collect_data()

                # Wait for next interval
                time.sleep(interval)

            except KeyboardInterrupt:
                self.logger.info("Keyboard interrupt received")
                break
            except Exception as e:
                self.logger.error(f"Error in main loop: {e}")
                time.sleep(interval)

        self.logger.info("ModbusCollector shutting down...")
        self._cleanup()

    def _cleanup(self):
        """Cleanup resources"""
        if self.modbus_client:
            self.modbus_client.close()
        if self.db_conn and not self.db_conn.closed:
            self.db_conn.close()
        self.logger.info("Cleanup completed")


def main():
    """Main entry point"""
    collector = ModbusCollector()
    collector.run()


if __name__ == '__main__':
    main()
