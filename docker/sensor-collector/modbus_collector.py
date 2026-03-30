#!/usr/bin/env python3
"""
Modbus Sensor Collector for DAZ
Membaca data dari sensor Beijer BoX2Base via Modbus TCP
dan menyimpan ke PostgreSQL qdb.data_realtime
"""

import logging
import json
import math
import os
import signal
import sys
import time
from datetime import datetime
from pathlib import Path
from typing import Dict, List, Optional, Any
from urllib import request as urllib_request
from urllib.error import URLError, HTTPError
from urllib.parse import urlencode

import yaml
from pymodbus.client.sync import ModbusTcpClient
from pymodbus.exceptions import ModbusException
import psycopg2
from psycopg2.extras import RealDictCursor
from psycopg2.extensions import ISOLATION_LEVEL_AUTOCOMMIT
import struct


class ModbusCollector:
    """Main collector class"""

    DIAGNOSTIC_ORDER_COMBINATIONS = [
        ('big', 'big'),
        ('little', 'big'),
        ('big', 'little'),
        ('little', 'little'),
    ]

    def __init__(self, config_file: str = 'config.yaml'):
        self.config = self._load_config(config_file)
        self.running = True
        self.modbus_client = None
        self.db_conn = None
        self.parameter_configs: List[Dict[str, Any]] = []
        self.parameter_config_loaded_at = 0.0
        self.parameter_config_overrides: Dict[str, Dict[str, Any]] = {}
        self.diagnostic_log_cooldowns: Dict[str, float] = {}

        # Setup logging
        self._setup_logging()

        # Setup signal handlers for graceful shutdown
        signal.signal(signal.SIGINT, self._signal_handler)
        signal.signal(signal.SIGTERM, self._signal_handler)

        # Connect to databases
        self._connect_modbus()
        self._connect_postgres()
        self.parameter_configs = self._load_parameter_configs()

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
            config['app']['parameter_api_url'] = os.getenv(
                'PARAMETER_API_URL',
                config['app'].get('parameter_api_url', 'http://localhost:8081/api/v1/parameters')
            )
            config['app']['timeout'] = int(os.getenv(
                'APP_API_TIMEOUT',
                str(config['app'].get('timeout', 5))
            ))
            config['app']['parameter_refresh_interval_seconds'] = int(os.getenv(
                'PARAMETER_REFRESH_INTERVAL_SECONDS',
                str(config['app'].get('parameter_refresh_interval_seconds', 60))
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

    def _normalize_register_type(self, register_type: Optional[str]) -> str:
        value = (register_type or 'holding').strip().lower()

        if value not in ('holding', 'input'):
            return 'holding'

        return value

    def _normalize_datatype(self, data_type: Optional[str]) -> str:
        value = (data_type or 'float32').strip().lower()

        if value in ('float', 'float32be', 'floatbe'):
            return 'float32'

        return value

    def _normalize_word_or_byte_order(self, value: Optional[str]) -> str:
        normalized = (value or 'big').strip().lower()

        if normalized not in ('big', 'little'):
            return 'big'

        return normalized

    def _parameter_defaults_by_code(self) -> Dict[str, Dict[str, Any]]:
        return {
            str(parameter['code']).upper(): dict(parameter)
            for parameter in self.config.get('parameters', [])
        }

    def _build_api_parameter_url(self) -> str:
        base_url = self.config['app']['parameter_api_url']
        query = urlencode({
            'status': 'active',
            'stack_id': self.config['collector']['stack_id'],
        })

        separator = '&' if '?' in base_url else '?'

        return f"{base_url}{separator}{query}"

    def _build_parameter_config_from_api(self, item: Dict[str, Any], defaults: Dict[str, Dict[str, Any]]) -> Optional[Dict[str, Any]]:
        code = str(item.get('code', '')).strip()

        if not code:
            return None

        default_config = defaults.get(code.upper(), {})
        modbus_address = item.get('modbus_address')

        if modbus_address in (None, ''):
            self.logger.warning(f"Parameter {code} missing modbus_address in API payload, skipping dynamic config")
            return None

        parameter_config = {
            'code': code,
            'name': item.get('name') or default_config.get('name') or code,
            'register': int(str(modbus_address)),
            'register_type': self._normalize_register_type(item.get('modbus_register_type') or default_config.get('register_type')),
            'data_type': self._normalize_datatype(item.get('modbus_datatype') or default_config.get('data_type')),
            'scale': float(default_config.get('scale', 1.0)),
            'description': item.get('name') or default_config.get('description') or code,
        }

        optional_fields = {
            'unit': ('unit',),
            'address_base': ('modbus_address_base', 'address_base'),
            'zero_based': ('modbus_zero_based', 'zero_based'),
            'word_order': ('modbus_word_order', 'word_order'),
            'byte_order': ('modbus_byte_order', 'byte_order'),
        }

        for config_key, source_keys in optional_fields.items():
            value = None

            for source_key in source_keys:
                if item.get(source_key) not in (None, ''):
                    value = item.get(source_key)
                    break

            if value in (None, ''):
                value = default_config.get(config_key)

            if value in (None, ''):
                continue

            if config_key in ('word_order', 'byte_order'):
                parameter_config[config_key] = self._normalize_word_or_byte_order(str(value))
                continue

            if config_key == 'address_base':
                parameter_config[config_key] = int(value)
                continue

            if config_key == 'zero_based':
                if isinstance(value, bool):
                    parameter_config[config_key] = value
                else:
                    parameter_config[config_key] = str(value).strip().lower() in ('1', 'true', 'yes', 'on')
                continue

            parameter_config[config_key] = value

        return parameter_config

    def _fetch_parameter_configs_from_api(self) -> List[Dict[str, Any]]:
        request = urllib_request.Request(
            self._build_api_parameter_url(),
            headers={'Accept': 'application/json'},
            method='GET',
        )

        with urllib_request.urlopen(request, timeout=self.config['app']['timeout']) as response:
            body = json.loads(response.read().decode('utf-8'))

        payload = body.get('data', [])
        defaults = self._parameter_defaults_by_code()
        parameters: List[Dict[str, Any]] = []

        for item in payload:
            parameter_config = self._build_parameter_config_from_api(item, defaults)

            if parameter_config is not None:
                parameters.append(parameter_config)

        return parameters

    def _load_parameter_configs(self) -> List[Dict[str, Any]]:
        try:
            parameters = self._fetch_parameter_configs_from_api()

            if parameters:
                parameters = self._merge_parameter_config_overrides(parameters)
                self.parameter_config_loaded_at = time.time()
                self.logger.info(
                    "Loaded parameter configuration from API: %s",
                    ', '.join(f"{parameter['code']}@{parameter['register']}" for parameter in parameters)
                )
                return parameters

            self.logger.warning("Parameter API returned no active parameters, falling back to config.yaml")
        except Exception as error:
            self.logger.error(f"Failed to load parameter config from API: {error}")

        fallback_parameters = self._merge_parameter_config_overrides(list(self.config.get('parameters', [])))
        self.parameter_config_loaded_at = time.time()
        self.logger.warning(
            "Using fallback parameter configuration from config.yaml: %s",
            ', '.join(f"{parameter['code']}@{parameter['register']}" for parameter in fallback_parameters)
        )

        return fallback_parameters

    def _merge_parameter_config_overrides(self, parameters: List[Dict[str, Any]]) -> List[Dict[str, Any]]:
        merged_parameters: List[Dict[str, Any]] = []

        for parameter in parameters:
            code = str(parameter.get('code', '')).upper()
            override = self.parameter_config_overrides.get(code, {})

            if override:
                merged_parameters.append({
                    **parameter,
                    **override,
                })
                continue

            merged_parameters.append(parameter)

        return merged_parameters

    def _refresh_parameter_configs_if_due(self, force: bool = False) -> None:
        refresh_interval = int(self.config['app'].get('parameter_refresh_interval_seconds', 60))

        if not force and self.parameter_configs and (time.time() - self.parameter_config_loaded_at) < refresh_interval:
            return

        self.parameter_configs = self._load_parameter_configs()

    def _should_emit_rate_limited_log(self, key: str, cooldown_seconds: int = 60) -> bool:
        current_time = time.time()
        last_emitted_at = self.diagnostic_log_cooldowns.get(key, 0.0)

        if (current_time - last_emitted_at) < cooldown_seconds:
            return False

        self.diagnostic_log_cooldowns[key] = current_time

        return True

    def _resolve_register_address(self, param_config: Dict) -> int:
        register = int(param_config['register'])
        has_explicit_addressing = 'address_base' in param_config or 'zero_based' in param_config

        if not has_explicit_addressing:
            return register

        address_base = int(param_config.get('address_base', 1))
        zero_based = bool(param_config.get('zero_based', False))

        if zero_based:
            return register

        return register - address_base

    @staticmethod
    def decode_float32_registers(registers: List[int], word_order: str = 'big', byte_order: str = 'big') -> float:
        words = list(registers)

        if word_order == 'little':
            words.reverse()

        payload = b''.join(word.to_bytes(2, byteorder='big', signed=False) for word in words)

        if byte_order == 'little':
            payload = b''.join(payload[index:index + 2][::-1] for index in range(0, len(payload), 2))

        return struct.unpack('>f', payload)[0]

    def _decode_registers(self, registers: List[int], param_config: Dict) -> float:
        data_type = self._normalize_datatype(param_config.get('data_type'))

        if data_type in ('unsign', 'uint16', 'uint32'):
            if len(registers) == 1:
                return float(registers[0])

            value = 0
            for register in registers:
                value = (value << 16) | register

            return float(value)

        word_order = self._normalize_word_or_byte_order(param_config.get('word_order'))
        byte_order = self._normalize_word_or_byte_order(param_config.get('byte_order'))

        return self.decode_float32_registers(registers, word_order, byte_order)

    def _register_count(self, param_config: Dict) -> int:
        return 2 if self._normalize_datatype(param_config.get('data_type')) == 'float32' else 1

    def _read_registers(self, param_config: Dict) -> Dict[str, Any]:
        register_type = self._normalize_register_type(param_config.get('register_type'))
        register_address = self._resolve_register_address(param_config)
        read_context = {
            'parameter_code': param_config.get('code'),
            'register': param_config.get('register'),
            'register_address': register_address,
            'register_type': register_type,
            'data_type': self._normalize_datatype(param_config.get('data_type')),
            'address_base': param_config.get('address_base', 'direct'),
            'zero_based': bool(param_config.get('zero_based', False)),
            'word_order': param_config.get('word_order', 'big'),
            'byte_order': param_config.get('byte_order', 'big'),
        }

        count = self._register_count(param_config)

        if register_type == 'input':
            response = self.modbus_client.read_input_registers(
                address=register_address,
                count=count,
                unit=self.config['sensor']['unit_id']
            )
        else:
            response = self.modbus_client.read_holding_registers(
                address=register_address,
                count=count,
                unit=self.config['sensor']['unit_id']
            )

        if response.isError():
            raise ModbusException(str(response))

        return {
            'registers': response.registers,
            'context': read_context,
        }

    def _plausibility_bounds(self, parameter_code: str) -> Optional[tuple]:
        code = str(parameter_code).upper()

        if code == 'SO2':
            return (0.0, 5000.0)

        if code == 'CO':
            return (0.01, float('inf'))

        return None

    def _is_plausible_probe_value(self, parameter_code: str, value: float) -> bool:
        if not math.isfinite(value):
            return False

        bounds = self._plausibility_bounds(parameter_code)

        if bounds is None:
            return True

        lower_bound, upper_bound = bounds

        return lower_bound <= value <= upper_bound

    def _should_probe_so2_after_success(self, value: float) -> bool:
        return (not math.isfinite(value)) or value <= 1.0 or value > 5000.0

    def _classify_co_value(self, value: Optional[float]) -> str:
        if value is None:
            return 'failed'

        if not math.isfinite(value):
            return 'implausible_non_finite'

        if value == 0.0:
            return 'raw_zero'

        if value < 0.0:
            return 'implausible_negative'

        if value < 0.01:
            return 'implausible_tiny'

        return 'ok'

    def _should_probe_co_after_success(self, value: float) -> bool:
        return self._classify_co_value(value) != 'ok'

    def _log_co_read_result(self, read_result: Dict[str, Any]) -> None:
        self.logger.info(
            "CO read observation | status=%s | value=%s | context=%s | raw_registers=%s | error=%s",
            read_result.get('read_status'),
            read_result.get('value'),
            read_result.get('context'),
            read_result.get('raw_registers'),
            read_result.get('error'),
        )

    def _probe_candidates(self, param_config: Dict) -> List[Dict[str, Any]]:
        base_candidate = dict(param_config)
        register_type = self._normalize_register_type(param_config.get('register_type'))
        candidates: List[Dict[str, Any]] = []
        seen = set()

        for candidate_register_type in [register_type, 'input' if register_type == 'holding' else 'holding']:
            for explicit_addressing in [None, {'address_base': 1, 'zero_based': False}]:
                for word_order, byte_order in self.DIAGNOSTIC_ORDER_COMBINATIONS:
                    candidate = dict(base_candidate)
                    candidate['register_type'] = candidate_register_type
                    candidate['word_order'] = word_order
                    candidate['byte_order'] = byte_order

                    if explicit_addressing is None:
                        candidate.pop('address_base', None)
                        candidate.pop('zero_based', None)
                    else:
                        candidate.update(explicit_addressing)

                    signature = (
                        candidate['register_type'],
                        candidate.get('address_base', 'direct'),
                        candidate.get('zero_based', False),
                        candidate['word_order'],
                        candidate['byte_order'],
                    )

                    if signature in seen:
                        continue

                    seen.add(signature)
                    candidates.append(candidate)

        return candidates

    def _probe_parameter_variants(self, param_config: Dict) -> Optional[Dict[str, Any]]:
        parameter_code = str(param_config.get('code', '')).upper()

        if self._should_emit_rate_limited_log(f"{parameter_code}:probe-start", 45):
            self.logger.warning("Starting %s diagnostic probe sequence", parameter_code)

        for candidate in self._probe_candidates(param_config):
            try:
                if self.modbus_client.socket is None:
                    self._connect_modbus()

                register_result = self._read_registers(candidate)
                value = self._decode_registers(register_result['registers'], candidate)

                self.logger.warning(
                    "%s diagnostic probe success | context=%s | raw_registers=%s | decoded_value=%s",
                    parameter_code,
                    register_result['context'],
                    register_result['registers'],
                    value,
                )

                if self._is_plausible_probe_value(parameter_code, value):
                    if self._should_emit_rate_limited_log(f"{parameter_code}:probe-selected", 45):
                        self.logger.warning(
                            "%s diagnostic selected probe result | recommended_config=%s",
                            parameter_code,
                            register_result['context'],
                        )

                    if 'scale' in candidate:
                        value = value * candidate['scale']

                    return {
                        'value': value,
                        'read_status': 'ok',
                        'error': None,
                        'context': register_result['context'],
                        'raw_registers': register_result['registers'],
                        'diagnostic_used': True,
                    }
            except Exception as error:
                self.logger.warning(
                    "%s diagnostic probe failed | candidate=%s | error=%s",
                    parameter_code,
                    {
                        'register': candidate.get('register'),
                        'register_type': candidate.get('register_type'),
                        'address_base': candidate.get('address_base', 'direct'),
                        'zero_based': candidate.get('zero_based', False),
                        'word_order': candidate.get('word_order', 'big'),
                        'byte_order': candidate.get('byte_order', 'big'),
                    },
                    error,
                )

                try:
                    self._reconnect_modbus_after_read_failure(candidate)
                except Exception as reconnect_error:
                    self.logger.error(f"Failed to reconnect during {parameter_code} diagnostics: {reconnect_error}")

        return None

    def _remember_working_parameter_config(self, param_config: Dict, probe_result: Dict[str, Any]) -> None:
        if not probe_result.get('diagnostic_used'):
            return

        context = probe_result.get('context') or {}
        code = str(param_config.get('code', '')).upper()

        if not code:
            return

        override = {
            'register_type': self._normalize_register_type(context.get('register_type')),
            'word_order': self._normalize_word_or_byte_order(context.get('word_order')),
            'byte_order': self._normalize_word_or_byte_order(context.get('byte_order')),
        }

        address_base = context.get('address_base', 'direct')
        zero_based = bool(context.get('zero_based', False))

        if address_base == 'direct':
            override.pop('address_base', None)
            override.pop('zero_based', None)
        else:
            override['address_base'] = int(address_base)
            override['zero_based'] = zero_based

        if self.parameter_config_overrides.get(code) == override:
            return

        self.parameter_config_overrides[code] = override

        for index, existing_config in enumerate(self.parameter_configs):
            if str(existing_config.get('code', '')).upper() != code:
                continue

            updated_config = {
                **existing_config,
                **override,
            }

            if address_base == 'direct':
                updated_config.pop('address_base', None)
                updated_config.pop('zero_based', None)

            self.parameter_configs[index] = updated_config

        self.logger.info("Learned stable %s Modbus config from diagnostics: %s", code, override)

    def _reconnect_modbus_after_read_failure(self, param_config: Dict) -> None:
        try:
            if self.modbus_client:
                self.modbus_client.close()
        except Exception:
            pass

        self.logger.warning(
            "Resetting Modbus connection after read failure",
            extra={
                'parameter_code': param_config.get('code'),
                'register': param_config.get('register'),
                'register_type': self._normalize_register_type(param_config.get('register_type')),
            }
        )

        self._connect_modbus()

    def read_parameter(self, param_config: Dict) -> Dict[str, Any]:
        """Read a single parameter from Modbus sensor"""
        parameter_code = str(param_config.get('code', '')).upper()

        try:
            register_result = self._read_registers(param_config)
            value = self._decode_registers(register_result['registers'], param_config)

            if 'scale' in param_config:
                value = value * param_config['scale']

            if parameter_code == 'SO2' and self._should_probe_so2_after_success(value):
                probe_result = self._probe_parameter_variants(param_config)

                if probe_result is not None and probe_result.get('value') not in (None, 0.0):
                    self._remember_working_parameter_config(param_config, probe_result)
                    if self._should_emit_rate_limited_log('SO2:suspicious-replaced', 45):
                        self.logger.warning(
                            "SO2 standard read looked suspicious, replacing with diagnostic value | standard_value=%s | diagnostic_value=%s",
                            value,
                            probe_result.get('value'),
                        )

                    return probe_result

            if parameter_code == 'CO' and self._should_probe_co_after_success(value):
                probe_result = self._probe_parameter_variants(param_config)

                if probe_result is not None and self._classify_co_value(probe_result.get('value')) == 'ok':
                    self._remember_working_parameter_config(param_config, probe_result)
                    if self._should_emit_rate_limited_log('CO:suspicious-replaced', 45):
                        self.logger.warning(
                            "CO standard read looked suspicious, replacing with diagnostic value | standard_value=%s | diagnostic_value=%s",
                            value,
                            probe_result.get('value'),
                        )

                    return probe_result

                classification = self._classify_co_value(value)
                suspicious_result = {
                    'value': value,
                    'read_status': classification,
                    'error': None,
                    'context': register_result['context'],
                    'raw_registers': register_result['registers'],
                }
                self._log_co_read_result(suspicious_result)

                return suspicious_result

            if parameter_code == 'CO':
                ok_result = {
                    'value': value,
                    'read_status': 'ok',
                    'error': None,
                    'context': register_result['context'],
                    'raw_registers': register_result['registers'],
                }
                self._log_co_read_result(ok_result)

                return ok_result

            return {
                'value': value,
                'read_status': 'ok',
                'error': None,
                'context': register_result['context'],
                'raw_registers': register_result['registers'],
            }

        except Exception as e:
            failure_context = {
                'parameter_code': param_config.get('code'),
                'register': param_config.get('register'),
                'register_type': self._normalize_register_type(param_config.get('register_type')),
                'data_type': self._normalize_datatype(param_config.get('data_type')),
                'register_address': self._resolve_register_address(param_config),
                'address_base': param_config.get('address_base', 'direct'),
                'zero_based': bool(param_config.get('zero_based', False)),
                'word_order': self._normalize_word_or_byte_order(param_config.get('word_order')),
                'byte_order': self._normalize_word_or_byte_order(param_config.get('byte_order')),
            }
            self.logger.error(f"Exception reading {param_config['code']}: {e} | context={failure_context}")

            if 'unexpectedly closed' in str(e).lower() or 'connection' in str(e).lower():
                try:
                    self._reconnect_modbus_after_read_failure(param_config)
                except Exception as reconnect_error:
                    self.logger.error(f"Failed to reconnect Modbus after read error: {reconnect_error}")

            if parameter_code in ('SO2', 'CO'):
                probe_result = self._probe_parameter_variants(param_config)

                if probe_result is not None:
                    self._remember_working_parameter_config(param_config, probe_result)
                    if parameter_code == 'CO':
                        self._log_co_read_result(probe_result)
                    return probe_result

            failed_result = {
                'value': None,
                'read_status': 'failed',
                'error': str(e),
                'context': failure_context,
            }

            if parameter_code == 'CO':
                self._log_co_read_result(failed_result)

            return failed_result

    def transform_batch(self, readings: Dict[str, Optional[float]], waktu: datetime) -> Dict[str, Dict[str, Any]]:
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
                    None if values.get('value') is None else float(values.get('value')),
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
        self._refresh_parameter_configs_if_due(force=not self.parameter_configs)

        readings: Dict[str, Optional[float]] = {}
        waktu = datetime.now()

        for param in self.parameter_configs:
            try:
                read_result = self.read_parameter(param)
                readings[param['code']] = read_result.get('value')

                if read_result.get('read_status') != 'ok':
                    self.logger.warning(
                        f"Failed to read {param['code']}, storing null result | context={read_result.get('context')} | error={read_result.get('error')}"
                    )

            except Exception as e:
                self.logger.error(f"Error processing {param['code']}: {e}")
                readings[param['code']] = None

        transformed = self.transform_batch(readings, waktu)

        if 'CO' in transformed:
            self.logger.info(
                "CO transform observation | raw_value=%s | value=%s | value_normalisasi=%s | value_final=%s | transformation_status=%s",
                readings.get('CO'),
                transformed['CO'].get('value'),
                transformed['CO'].get('value_normalisasi'),
                transformed['CO'].get('value_final'),
                transformed['CO'].get('transformation_status'),
            )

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
