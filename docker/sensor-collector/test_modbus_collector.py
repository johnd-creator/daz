import importlib.util
import math
import struct
import sys
import types
import unittest
from pathlib import Path


MODULE_PATH = Path(__file__).with_name('modbus_collector.py')
if 'pymodbus' not in sys.modules:
    pymodbus_module = types.ModuleType('pymodbus')
    client_module = types.ModuleType('pymodbus.client')
    sync_module = types.ModuleType('pymodbus.client.sync')
    exceptions_module = types.ModuleType('pymodbus.exceptions')

    class DummyModbusClient:
        def __init__(self, *args, **kwargs) -> None:
            self.socket = None

    class DummyModbusException(Exception):
        pass

    sync_module.ModbusTcpClient = DummyModbusClient
    exceptions_module.ModbusException = DummyModbusException

    sys.modules['pymodbus'] = pymodbus_module
    sys.modules['pymodbus.client'] = client_module
    sys.modules['pymodbus.client.sync'] = sync_module
    sys.modules['pymodbus.exceptions'] = exceptions_module

if 'psycopg2' not in sys.modules:
    psycopg2_module = types.ModuleType('psycopg2')
    extras_module = types.ModuleType('psycopg2.extras')
    extensions_module = types.ModuleType('psycopg2.extensions')

    extras_module.RealDictCursor = object
    extensions_module.ISOLATION_LEVEL_AUTOCOMMIT = 0
    psycopg2_module.connect = lambda *args, **kwargs: None

    sys.modules['psycopg2'] = psycopg2_module
    sys.modules['psycopg2.extras'] = extras_module
    sys.modules['psycopg2.extensions'] = extensions_module

SPEC = importlib.util.spec_from_file_location('modbus_collector', MODULE_PATH)
MODULE = importlib.util.module_from_spec(SPEC)
assert SPEC.loader is not None
SPEC.loader.exec_module(MODULE)

ModbusCollector = MODULE.ModbusCollector


class ModbusCollectorDecodeTest(unittest.TestCase):
    def test_decode_float32_registers_matches_big_endian_reference(self) -> None:
        payload = struct.pack('>f', 12.5)
        registers = [
            int.from_bytes(payload[0:2], byteorder='big', signed=False),
            int.from_bytes(payload[2:4], byteorder='big', signed=False),
        ]

        decoded = ModbusCollector.decode_float32_registers(registers, 'big', 'big')

        self.assertAlmostEqual(decoded, 12.5, places=5)

    def test_decode_float32_registers_supports_little_word_order(self) -> None:
        registers = [0x0000, 0x4148]

        decoded = ModbusCollector.decode_float32_registers(registers, 'little', 'big')

        self.assertAlmostEqual(decoded, 12.5, places=5)

    def test_decode_float32_registers_supports_little_byte_order(self) -> None:
        registers = [0x4841, 0x0000]

        decoded = ModbusCollector.decode_float32_registers(registers, 'big', 'little')

        self.assertAlmostEqual(decoded, 12.5, places=5)

    def test_co_plausibility_rejects_non_finite_and_large_values(self) -> None:
        collector = ModbusCollector.__new__(ModbusCollector)

        self.assertFalse(collector._is_plausible_probe_value('CO', math.inf))
        self.assertFalse(collector._is_plausible_probe_value('CO', 1e-9))
        self.assertTrue(collector._is_plausible_probe_value('CO', 5001.0))
        self.assertTrue(collector._is_plausible_probe_value('CO', 125.0))

    def test_co_successful_zero_read_is_classified_for_diagnostics(self) -> None:
        collector = ModbusCollector.__new__(ModbusCollector)

        self.assertEqual(collector._classify_co_value(0.0), 'raw_zero')
        self.assertTrue(collector._should_probe_co_after_success(0.0))

    def test_co_positive_read_remains_operational(self) -> None:
        collector = ModbusCollector.__new__(ModbusCollector)

        self.assertEqual(collector._classify_co_value(71.6251907349), 'ok')
        self.assertFalse(collector._should_probe_co_after_success(71.6251907349))

    def test_co_tiny_positive_read_is_classified_for_diagnostics(self) -> None:
        collector = ModbusCollector.__new__(ModbusCollector)

        self.assertEqual(collector._classify_co_value(1e-9), 'implausible_tiny')
        self.assertTrue(collector._should_probe_co_after_success(1e-9))

    def test_learned_diagnostic_config_updates_runtime_parameter_config(self) -> None:
        collector = ModbusCollector.__new__(ModbusCollector)
        collector.parameter_config_overrides = {}
        collector.parameter_configs = [{
            'code': 'CO',
            'register': 3126,
            'register_type': 'holding',
        }]
        collector.logger = types.SimpleNamespace(info=lambda *args, **kwargs: None)

        collector._remember_working_parameter_config(
            {'code': 'CO'},
            {
                'diagnostic_used': True,
                'context': {
                    'register_type': 'holding',
                    'address_base': 1,
                    'zero_based': False,
                    'word_order': 'big',
                    'byte_order': 'big',
                },
            },
        )

        self.assertEqual(collector.parameter_config_overrides['CO']['address_base'], 1)
        self.assertFalse(collector.parameter_config_overrides['CO']['zero_based'])
        self.assertEqual(collector.parameter_configs[0]['address_base'], 1)

    def test_learned_direct_diagnostic_config_clears_offset_addressing(self) -> None:
        collector = ModbusCollector.__new__(ModbusCollector)
        collector.parameter_config_overrides = {}
        collector.parameter_configs = [{
            'code': 'SO2',
            'register': 3150,
            'register_type': 'holding',
            'address_base': 1,
            'zero_based': False,
        }]
        collector.logger = types.SimpleNamespace(info=lambda *args, **kwargs: None)

        collector._remember_working_parameter_config(
            {'code': 'SO2'},
            {
                'diagnostic_used': True,
                'context': {
                    'register_type': 'holding',
                    'address_base': 'direct',
                    'zero_based': False,
                    'word_order': 'big',
                    'byte_order': 'big',
                },
            },
        )

        self.assertNotIn('address_base', collector.parameter_config_overrides['SO2'])
        self.assertNotIn('address_base', collector.parameter_configs[0])


if __name__ == '__main__':
    unittest.main()
