#!/usr/bin/env python3
"""
Auto-discovery script for Modbus registers
Scans register 40001-40100 to find valid parameters
"""

import yaml
from pymodbus.client.sync import ModbusTcpClient
from pymodbus.exceptions import ModbusException
import struct


def discover_registers(sensor_ip: str, sensor_port: int = 502, unit_id: int = 1):
    """Discover valid Modbus registers"""

    print(f"Connecting to {sensor_ip}:{sensor_port}...")

    client = ModbusTcpClient(
        host=sensor_ip,
        port=sensor_port,
        timeout=3
    )

    if not client.connect():
        print("Failed to connect to sensor")
        return []

    print("Scanning registers 40001-40100...")

    valid_registers = []

    # Scan registers 40001-40100
    for reg in range(40001, 40101, 2):  # Step by 2 (FLOAT = 2 registers)
        try:
            address = reg - 40001

            response = client.read_holding_registers(
                address=address,
                count=2,
                unit=unit_id
            )

            if not response.isError():
                # Try to decode as float
                value_int = (response.registers[0] << 16) | response.registers[1]

                # Check if reasonable float value
                try:
                    value = struct.unpack('>f', struct.pack('>I', value_int))[0]

                    # Filter out invalid values
                    if 0.0 <= value <= 10000.0 and not (value != value):  # Not NaN
                        valid_registers.append({
                            'register': reg,
                            'sample_value': value,
                            'raw_high': response.registers[0],
                            'raw_low': response.registers[1]
                        })
                        print(f"✓ Register {reg}: {value:.4f}")
                except:
                    pass

        except Exception as e:
            pass

    client.close()

    return valid_registers


def generate_config(valid_registers):
    """Generate config.yaml parameters section"""

    parameters = [
        {'code': 'SO2', 'register': 40001, 'data_type': 'float', 'description': 'Sulfur Dioxide', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'NOx', 'register': 40003, 'data_type': 'float', 'description': 'Nitrogen Oxides', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'O2', 'register': 40005, 'data_type': 'float', 'description': 'Oxygen', 'unit': '%', 'scale': 1.0},
        {'code': 'PM', 'register': 40007, 'data_type': 'float', 'description': 'Particulate Matter', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'Hg', 'register': 40009, 'data_type': 'float', 'description': 'Mercury', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'CO2', 'register': 40011, 'data_type': 'float', 'description': 'Carbon Dioxide', 'unit': '%', 'scale': 1.0},
        {'code': 'Laju_alir', 'register': 40013, 'data_type': 'float', 'description': 'Flow Rate', 'unit': 'm³/s', 'scale': 1.0},
        {'code': 'NO', 'register': 40015, 'data_type': 'float', 'description': 'Nitric Oxide', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'NO2', 'register': 40017, 'data_type': 'float', 'description': 'Nitrogen Dioxide', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'CO', 'register': 40019, 'data_type': 'float', 'description': 'Carbon Monoxide', 'unit': 'mg/Nm³', 'scale': 1.0},
        {'code': 'Flow', 'register': 40021, 'data_type': 'float', 'description': 'Flow Velocity', 'unit': 'm/s', 'scale': 1.0},
        {'code': 'Temp', 'register': 40023, 'data_type': 'float', 'description': 'Temperature', 'unit': '°C', 'scale': 1.0},
        {'code': 'Humidity', 'register': 40025, 'data_type': 'float', 'description': 'Humidity', 'unit': '%', 'scale': 1.0},
        {'code': 'Pressure', 'register': 40027, 'data_type': 'float', 'description': 'Pressure', 'unit': 'kPa', 'scale': 1.0},
    ]

    print("\n" + "="*80)
    print("VALID REGISTERS FOUND:")
    print("="*80)
    for reg_info in valid_registers:
        print(f"Register {reg_info['register']}: {reg_info['sample_value']:.4f}")

    print("\n" + "="*80)
    print("SUGGESTED CONFIG (copy to config.yaml):")
    print("="*80)
    print("parameters:")
    for param in parameters:
        print(f"  - code: \"{param['code']}\"")
        print(f"    register: {param['register']}")
        print(f"    data_type: \"{param['data_type']}\"")
        print(f"    description: \"{param['description']}\"")
        print(f"    unit: \"{param['unit']}\"")
        print(f"    scale: {param['scale']}")
        print()


if __name__ == '__main__':
    SENSOR_IP = "172.16.201.132"

    valid_regs = discover_registers(SENSOR_IP)
    generate_config(valid_regs)
