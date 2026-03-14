# Parameter Formulas Guide

## Table of Contents
1. [Introduction](#introduction)
2. [Formula Pipeline](#formula-pipeline)
3. [Supported Operators](#supported-operators)
4. [Supported Functions](#supported-functions)
5. [Available Variables](#available-variables)
6. [Common Formula Examples](#common-formula-examples)
7. [Testing Formulas](#testing-formulas)
8. [Formula History & Rollback](#formula-history--rollback)
9. [Security Considerations](#security-considerations)
10. [Troubleshooting](#troubleshooting)

---

## Introduction

Parameter formulas allow you to transform raw sensor data during the aggregation process. This feature enables you to:

- **Normalize** sensor readings to compensate for drift
- **Adjust** values with custom formulas
- **Apply constant offsets** for calibration
- **Perform O2 correction** for emission calculations
- **Test formulas** before applying them to production data
- **Track all changes** with automatic audit trail
- **Rollback** to previous versions if needed

### Key Features

- ✅ **Safe Formula Evaluation**: No `eval()` - uses secure whitelist approach
- ✅ **Real-time Validation**: Get instant feedback on formula syntax
- ✅ **Interactive Testing**: Test formulas with sample values
- ✅ **Historical Preview**: See formula impact on real historical data
- ✅ **Change Tracking**: All changes logged with user attribution
- ✅ **One-click Rollback**: Restore previous formula versions instantly

---

## Formula Pipeline

Formulas are applied in a specific sequence during data aggregation:

```
Raw Sensor Value
      ↓
[1] Normalize Formula
      ↓
[2] Adjust Formula
      ↓
[3] Constant Offset
      ↓
[4] Correction Formula (if enabled)
      ↓
Final Processed Value
```

### Stage Details

#### 1. Normalize Formula
- **Purpose**: Compensate for sensor drift or scaling issues
- **Use Case**: Convert raw sensor readings to standardized units
- **Example**: `$value * 0.95` (compensate for 5% sensor drift)

#### 2. Adjust Formula
- **Purpose**: Apply additional transformations after normalization
- **Use Case**: Add offset or apply secondary corrections
- **Example**: `$value + 10` (add fixed offset)

#### 3. Constant Offset
- **Purpose**: Add (or subtract) a constant value
- **Use Case**: Calibration adjustments
- **Example**: `5` (add 5 to final value)
- **Note**: This is a simple numeric value, not a formula

#### 4. Correction Formula
- **Purpose**: Apply complex corrections (e.g., O2 reference correction)
- **Use Case**: Convert to standard conditions
- **Example**: `$value * (21 / (21 - $O2))` (O2 correction)
- **Requires**: "Enable Correction" checkbox must be checked

---

## Supported Operators

### Arithmetic Operators
| Operator | Description | Example | Result |
|----------|-------------|---------|--------|
| `+` | Addition | `$value + 10` | 110 |
| `-` | Subtraction | `$value - 10` | 90 |
| `*` | Multiplication | `$value * 2` | 200 |
| `/` | Division | `$value / 2` | 50 |
| `%` | Modulus | `$value % 3` | 1 |
| `**` | Power | `$value ** 2` | 10000 |

### Comparison Operators
| Operator | Description | Example |
|----------|-------------|---------|
| `<` | Less than | `$value < 100` |
| `>` | Greater than | `$value > 100` |
| `<=` | Less than or equal | `$value <= 100` |
| `>=` | Greater than or equal | `$value >= 100` |
| `==` | Equal | `$value == 100` |
| `!=` | Not equal | `$value != 100` |

### Parentheses
- `(` and `)`: Control operator precedence
- Example: `($value + 10) * 2` → adds 10, then multiplies by 2

---

## Supported Functions

### Basic Functions
| Function | Description | Example | Result |
|----------|-------------|---------|--------|
| `abs(x)` | Absolute value | `abs(-100)` | 100 |
| `min(a,b)` | Minimum of two values | `min(100, 50)` | 50 |
| `max(a,b)` | Maximum of two values | `max(100, 50)` | 100 |
| `round(x)` | Round to nearest integer | `round(99.6)` | 100 |
| `ceil(x)` | Round up | `ceil(99.1)` | 100 |
| `floor(x)` | Round down | `floor(99.9)` | 99 |

### Advanced Functions
| Function | Description | Example | Result |
|----------|-------------|---------|--------|
| `sqrt(x)` | Square root | `sqrt(100)` | 10 |
| `pow(x,n)` | Power (x^n) | `pow(5, 3)` | 125 |
| `log(x)` | Natural logarithm | `log(100)` | 4.605 |
| `log10(x)` | Base 10 logarithm | `log10(100)` | 2 |
| `exp(x)` | Exponential (e^x) | `exp(2)` | 7.389 |

### Trigonometric Functions
| Function | Description |
|----------|-------------|
| `sin(x)` | Sine |
| `cos(x)` | Cosine |
| `tan(x)` | Tangent |
| `asin(x)` | Arc sine |
| `acos(x)` | Arc cosine |
| `atan(x)` | Arc tangent |

---

## Available Variables

| Variable | Description | Use Case |
|----------|-------------|----------|
| `$value` | Current sensor value | Required in most formulas |
| `$O2` | Oxygen level (%) | O2 correction formulas |
| `$threshold` | Parameter threshold value | Threshold-based adjustments |
| `$constant` | Constant offset value | Reference constant in formulas |

### Variable Scope

- **$value**: Always available (raw or intermediate value)
- **$O2**: Available if O2 data exists (from `data_realtime` table)
- **$threshold**: From parameter configuration
- **$constant**: From parameter configuration

---

## Common Formula Examples

### Example 1: Simple Normalization
**Scenario**: Sensor reads 5% higher than actual

```
Normalize: $value * 0.95
```

**Calculation**:
- Input: 500 mg/Nm³
- Output: 475 mg/Nm³ (500 × 0.95)

### Example 2: Sensor Offset Calibration
**Scenario**: Sensor always reads 10 units too high

```
Adjust: $value - 10
```

**Calculation**:
- Input: 110 mg/Nm³
- Output: 100 mg/Nm³ (110 - 10)

### Example 3: O2 Reference Correction
**Scenario**: Convert to 7% O2 reference (standard for emissions)

```
Correction: $value * (21 / (21 - $O2))
Formula Type: Enable Correction = Yes
```

**Calculation** (with O2 = 7%):
- Input: 400 mg/Nm³
- Factor: 21 / (21 - 7) = 1.5
- Output: 600 mg/Nm³ (400 × 1.5)

### Example 4: Full Pipeline
**Scenario**: Complete sensor compensation

```
Normalize: $value * 0.9
Adjust: $value + 5
Constant: 2
Correction: $value * 1.1
Enable Correction: Yes
```

**Calculation**:
1. Input: 100
2. After Normalize: 90 (100 × 0.9)
3. After Adjust: 95 (90 + 5)
4. After Constant: 97 (95 + 2)
5. After Correction: 106.7 (97 × 1.1)

### Example 5: Value Clamping
**Scenario**: Ensure values stay within valid range

```
Normalize: max(0, min($value, 1000))
```

**Calculation**:
- Input 1: 1200 → Output: 1000 (clamped to max)
- Input 2: -50 → Output: 0 (clamped to min)
- Input 3: 500 → Output: 500 (unchanged)

### Example 6: Percentage Calculation
**Scenario**: Calculate percentage of threshold

```
Adjust: ($value / $threshold) * 100
```

**Calculation** (threshold = 500):
- Input: 250
- Output: 50% ((250 / 500) × 100)

---

## Testing Formulas

### Quick Test
1. Go to **Parameters** page
2. Click **Edit Formulas** on a parameter
3. Enter your formula in the editor
4. Real-time validation shows errors/warnings instantly
5. Click **Test Formula** button to test with a sample value

### Test & Preview Tab
1. Configure your formulas
2. Switch to **Test & Preview** tab
3. Enter test values (sensor value, O2, threshold, constant)
4. Click **Run Test** to see the full pipeline
5. Click **Batch Test** to see impact on historical data

### Historical Preview
The **Test & Preview** tab shows:
- Formula test results with step-by-step pipeline
- Impact on up to 50 historical data points
- Statistics: average, min, max changes
- Side-by-side comparison of raw vs. processed values

---

## Formula History & Rollback

### Automatic Tracking
Every formula change is automatically tracked:
- User who made the change
- Timestamp of change
- IP address
- Old formula values (before change)
- Optional change reason

### Viewing History
1. Go to **Parameters** page
2. Click **Edit Formulas** on a parameter
3. Switch to **Change History** tab
4. View all past changes with timestamps

### Rolling Back
1. In **Change History** tab, find the version to restore
2. Click **Rollback** button
3. Optionally enter a reason for rollback
4. Confirm the rollback

**Note**: Rollback creates a new history entry, so you can always undo the rollback.

---

## Security Considerations

### Safe Formula Evaluation
The formula system uses a **whitelist approach** for security:
- ✅ No `eval()` function (prevents code injection)
- ✅ Only allowed operators and functions
- ✅ Variable injection protection
- ✅ Dangerous pattern detection

### Dangerous Content (Blocked)
The following are **NOT allowed**:
- `eval()`, `exec()`, `system()`
- `shell_exec()`, `passthru()`
- File operations: `fopen()`, `fwrite()`
- Variable injection: `$_GET`, `$_POST`
- Backtick operator: `` ` ``

### Best Practices
1. **Test formulas** before applying to production
2. **Use the sandbox** to verify calculations
3. **Review history** before making changes
4. **Document changes** with change reasons
5. **Monitor performance** after formula changes

---

## Troubleshooting

### Common Issues

#### Issue: "Division by zero" error
**Solution**: Add a check or use a minimum value
```
Bad: $value / $O2
Good: $value / max($O2, 0.1)
```

#### Issue: Formula produces negative values
**Solution**: Clamp to minimum
```
Bad: $value - 1000
Good: max(0, $value - 1000)
```

#### Issue: Formula is too complex
**Solution**: Break into multiple stages
```
Bad: ($value * 0.95 + 10) * sqrt(2) / (21 - $O2) * 1.1
Good: 
  Normalize: $value * 0.95
  Adjust: $value + 10
  Correction: $value * 1.1 / (21 - $O2)
```

#### Issue: Slow aggregation performance
**Solution**: Simplify formulas or add indexes
```
Bad: pow($value, 10) + log($value) * sin($value)
Good: $value * 0.95 + 10
```

### Performance Tips

1. **Keep formulas simple**: Fewer operations = faster processing
2. **Avoid complex functions**: `sqrt()`, `log()` are slower than `+`, `-`, `*`, `/`
3. **Cache intermediate results**: Use pipeline stages instead of one complex formula
4. **Monitor aggregation time**: Check logs for slow formula evaluation

### Getting Help

- **Check formula syntax**: Use the real-time validation
- **Review examples**: See Common Formula Examples section
- **Test with sandbox**: Use Test & Preview tab
- **Check logs**: Review Laravel logs for errors
- **Contact support**: Reach out for complex scenarios

---

## Advanced Usage

### Conditional Formulas
Use comparison operators for conditional logic:

```
Adjust: $value > 500 ? $value * 0.9 : $value
```

### Multiple Transformations
Chain multiple operations:

```
Normalize: max(0, min($value, 1000)) * 0.95
Adjust: $value + abs($threshold - $value) * 0.1
```

### Scientific Calculations
Use advanced functions for scientific applications:

```
Correction: $value * exp($O2 / 100) * sqrt(2)
```

---

## API Reference

### Validate Formula
```bash
POST /api/v1/parameters/validate-formula
{
  "formula": "$value * 0.95",
  "formula_type": "normalize"
}
```

### Test Formula
```bash
POST /api/v1/parameters/{id}/test-formula
{
  "value": 100,
  "context": {
    "O2": 7,
    "threshold": 500,
    "constant": 5
  }
}
```

### Preview Formula Impact
```bash
GET /api/v1/parameters/{id}/preview-formula?sample_size=50
```

### Get Formula History
```bash
GET /api/v1/parameters/{id}/formula-history?limit=50
```

### Rollback Formula
```bash
POST /api/v1/parameters/{id}/rollback-formula
{
  "history_id": 123,
  "change_reason": "Rolling back to previous version"
}
```

---

## Version History

### v1.0.0 (2026-03-10)
- Initial release
- Formula pipeline (normalize → adjust → constant → correction)
- Real-time validation
- Interactive testing sandbox
- Formula history tracking
- Rollback functionality
- Security features (whitelist approach)

---

**Last Updated**: 2026-03-10
**Version**: 1.0.0
**Maintained By**: DAZ Development Team
