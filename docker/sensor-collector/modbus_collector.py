#!/usr/bin/env python3
"""
Modbus Sensor Collector for DAZ
Membaca data dari sensor Beijer BoX2Base via Modbus TCP
dan menyimpan ke PostgreSQL qdb.data_realtime
"""

import logging
import signal
import sys
import time
from datetime import datetime
from pathlib import Path
from typing import Dict, List, Optional, Any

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

    def save_to_database(self, param_code: str, value: float):
        """Save parameter value to database"""
        try:
            cursor = self.db_conn.cursor()

            # Prepare data
            stack_id = self.config['collector']['stack_id']
            waktu = datetime.now()

            # Insert into data_realtime
            sql = """
                INSERT INTO data_realtime (
                    parameter_code, stack_id,
                    value, value_normalisasi, value_correction, value_final,
                    waktu
                ) VALUES (%s, %s, %s, %s, %s, %s, %s)
            """

            cursor.execute(sql, (
                param_code,
                stack_id,
                value,           # value (raw)
                value,           # value_normalisasi (same for now)
                0.0,             # value_correction (no correction yet)
                value,           # value_final (same for now)
                waktu
            ))

            self.logger.debug(f"Saved {param_code}={value} to database")

        except Exception as e:
            self.logger.error(f"Failed to save {param_code} to database: {e}")

    def collect_data(self):
        """Collect data from all parameters"""
        self.logger.info("Starting data collection cycle...")

        for param in self.config['parameters']:
            try:
                # Read from sensor
                value = self.read_parameter(param)

                if value is None:
                    # Sensor error, save 0
                    self.logger.warning(f"Failed to read {param['code']}, saving 0")
                    value = 0.0

                # Save to database
                self.save_to_database(param['code'], value)

            except Exception as e:
                self.logger.error(f"Error processing {param['code']}: {e}")
                # Save 0 on error
                self.save_to_database(param['code'], 0.0)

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
