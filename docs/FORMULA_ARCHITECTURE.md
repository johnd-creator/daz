# Formula Architecture Documentation

## Overview

The Parameter Formula system provides a secure, performant way to transform sensor data during aggregation in the DAZ application. This document describes the technical architecture, implementation details, and design decisions.

---

## System Architecture

### Data Flow

```
[1] Sensor Hardware (Beijer Box2Base)
      ↓ Modbus TCP
[2] sensor_collector (Python)
      ↓ Insert every 1 second
[3] PostgreSQL qdb.data_realtime (raw data)
      ↓ Laravel Job (every 5 min)
[4] AggregateSensorData Job
      ↓ Apply Formula Pipeline
[5] MariaDB sensor_data (processed data)
      ↓ API
[6] Vue 3 Frontend (Dashboard)
```

### Components

#### Backend Components
1. **FormulaEvaluationService** (`app/Services/FormulaEvaluationService.php`)
   - Safe formula evaluation without `eval()`
   - Whitelist-based security
   - Shunting-yard algorithm for parsing

2. **FormulaValidationService** (`app/Services/FormulaValidationService.php`)
   - Real-time syntax validation
   - Security checks
   - Error and warning reporting

3. **ParameterObserver** (`app/Observers/ParameterObserver.php`)
   - Automatic audit trail
   - Change tracking
   - User attribution

4. **AggregateSensorData Job** (`app/Jobs/AggregateSensorData.php`)
   - Formula pipeline integration
   - Performance monitoring
   - Error handling

#### Frontend Components
1. **FormulaEditor.vue** - Real-time formula editor with validation
2. **FormulaSandbox.vue** - Interactive testing environment
3. **FormulaHistoryList.vue** - Change history viewer
4. **Parameters.vue** - Main parameter management page

#### Database Components
1. **parameters** table - Formula configuration
2. **parameter_formula_history** table - Audit trail
3. **sensor_data** table - Processed data output
4. **data_realtime** table (PostgreSQL) - Raw input

---

## Formula Pipeline Implementation

### Pipeline Stages

```php
public function applyFormulas(
    float $value,
    Parameter $parameter,
    array $context = []
): float {
    $currentValue = $value;

    // Stage 1: Normalize
    if (!empty($parameter->normalize)) {
        $currentValue = $this->evaluate($parameter->normalize, [
            'value' => $currentValue,
            ...$context
        ]);
    }

    // Stage 2: Adjust
    if (!empty($parameter->adjust)) {
        $currentValue = $this->evaluate($parameter->adjust, [
            'value' => $currentValue,
            ...$context
        ]);
    }

    // Stage 3: Constant
    if (!is_null($parameter->constant) && $parameter->constant != 0) {
        $currentValue += (float) $parameter->constant;
    }

    // Stage 4: Correction
    if (!empty($parameter->formula)) {
        if ($parameter->correction) {
            $currentValue = $this->evaluate($parameter->formula, [
                'value' => $currentValue,
                ...$context
            ]);
        }
    }

    return $currentValue;
}
```

### Integration with Aggregation

```php
// In AggregateSensorData job
foreach ($data as $item) {
    $rawValue = $item->value_raw ?? $item->value_final;
    $context = ['O2' => $item->O2 ?? 7];

    $processedValue = $formulaService->applyFormulas(
        $rawValue,
        $parameter,
        $context
    );

    $processedValues[] = $processedValue;
}

// Calculate statistics dari processed values
$avgValue = array_sum($processedValues) / count($processedValues);
```

---

## Formula Evaluation Algorithm

### Security: Whitelist Approach

**Problem**: Using `eval()` is dangerous (RCE vulnerability)

**Solution**: Custom parser with whitelist

```php
// Allowed operators
private const ALLOWED_OPERATORS = [
    '+', '-', '*', '/', '%', '**',
    '<', '>', '<=', '>=', '==', '!=', '(', ')'
];

// Allowed functions
private const ALLOWED_FUNCTIONS = [
    'abs', 'min', 'max', 'round', 'ceil', 'floor',
    'sqrt', 'pow', 'log', 'log10', 'exp',
    'sin', 'cos', 'tan', 'asin', 'acos', 'atan',
];

// Allowed variables
private const ALLOWED_VARIABLES = [
    'value', 'O2', 'threshold', 'constant'
];
```

### Parsing: Shunting-Yard Algorithm

**Input**: `"$value + 10 * 2"`

**Step 1: Tokenize**
```
['$value', '+', '10', '*', '2']
```

**Step 2: Inject Variables**
```
['100', '+', '10', '*', '2']
```

**Step 3: Convert to Postfix** (Shunting-yard)
```
['100', '10', '2', '*', '+']
```

**Step 4: Evaluate Postfix**
```
Stack: [100]
Stack: [100, 10]
Stack: [100, 10, 2]
Pop 2, 10 → 10 * 2 = 20 → Stack: [100, 20]
Pop 20, 100 → 100 + 20 = 120 → Stack: [120]
```

**Result**: 120

---

## Database Schema

### parameters Table

```sql
CREATE TABLE parameters (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(255) NOT NULL,
    threshold DECIMAL(10, 2),
    unit VARCHAR(50),
    
    -- Formula fields
    normalize TEXT,           -- Stage 1 formula
    adjust TEXT,              -- Stage 2 formula
    constant DECIMAL(20, 10), -- Stage 3 constant
    correction BOOLEAN,       -- Stage 4 flag
    formula TEXT,             -- Stage 4 formula
    
    cerobong_id BIGINT UNSIGNED,
    status VARCHAR(50),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    INDEX idx_param_code (code),
    INDEX idx_param_cerobong (cerobong_id)
);
```

### parameter_formula_history Table

```sql
CREATE TABLE parameter_formula_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parameter_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    
    -- Formula snapshot (OLD values)
    normalize TEXT,
    adjust TEXT,
    constant DECIMAL(20, 10),
    correction BOOLEAN,
    formula TEXT,
    
    change_reason VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (parameter_id) REFERENCES parameters(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_param_history_time (parameter_id, created_at),
    INDEX idx_param_history_user (user_id)
);
```

---

## API Endpoints

### Formula Management

#### Validate Formula
```php
POST /api/v1/parameters/validate-formula

Request:
{
  "formula": "$value * 0.95",
  "formula_type": "normalize"
}

Response:
{
  "success": true,
  "valid": true,
  "errors": [],
  "warnings": [],
  "normalized_formula": "$value * 0.95"
}
```

#### Test Formula
```php
POST /api/v1/parameters/{id}/test-formula

Request:
{
  "value": 100,
  "context": {
    "O2": 7,
    "threshold": 500,
    "constant": 5
  }
}

Response:
{
  "success": true,
  "original": 100,
  "result": 106.7,
  "parameter": {...}
}
```

#### Preview Formula Impact
```php
GET /api/v1/parameters/{id}/preview-formula?sample_size=50

Response:
{
  "success": true,
  "stats": {
    "sample_count": 50,
    "avg_difference": 5.2,
    "min_difference": -2.1,
    "max_difference": 12.3
  },
  "samples": [
    {
      "timestamp": "2026-03-10 10:00:00",
      "raw_value": 100,
      "processed_value": 106.7,
      "difference": 6.7
    },
    ...
  ]
}
```

#### Get Formula History
```php
GET /api/v1/parameters/{id}/formula-history?limit=50

Response:
{
  "success": true,
  "data": [
    {
      "id": 123,
      "snapshot": {
        "normalize": "$value * 0.95",
        "adjust": "$value + 10",
        ...
      },
      "change_reason": "Updated calibration",
      "created_at": "2026-03-10 10:00:00",
      "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
      },
      "ip_address": "192.168.1.100"
    },
    ...
  ]
}
```

#### Rollback Formula
```php
POST /api/v1/parameters/{id}/rollback-formula

Request:
{
  "history_id": 123,
  "change_reason": "Rolling back to previous version"
}

Response:
{
  "success": true,
  "message": "Formula rolled back successfully",
  "data": {...}
}
```

---

## Performance Considerations

### Target Metrics

| Metric | Target | Actual |
|--------|--------|--------|
| Formula evaluation | < 10ms | ~0.1ms |
| Aggregation job (100 points) | < 5s | ~0.5s |
| API validation response | < 1s | ~0.2s |

### Optimization Strategies

1. **Efficient Algorithm**
   - Shunting-yard: O(n) complexity
   - Stack-based evaluation: O(n) complexity
   - No recursive calls

2. **Database Indexes**
   ```sql
   CREATE INDEX idx_sensor_data_composite
   ON sensor_data(parameter_code, stack_id, waktu DESC);
   ```

3. **Batch Processing**
   - Process all data points in single job
   - Minimize database queries
   - Use array operations

4. **Caching**
   - Formula validation results cached
   - Parameter config cached in memory

### Performance Monitoring

```php
$startTime = microtime(true);

foreach ($data as $item) {
    $processedValue = $formulaService->applyFormulas(...);
}

$duration = (microtime(true) - $startTime) * 1000;

if ($duration > 5000) { // 5 seconds
    Log::alert('Slow aggregation detected', [
        'parameter' => $parameter->code,
        'duration_ms' => $duration,
    ]);
}
```

---

## Security Implementation

### Threat Model

**Attack Vectors**:
1. Code injection via `eval()`
2. Variable injection (`$_GET`, `$_POST`)
3. Dangerous function calls (`system()`, `exec()`)
4. Infinite loops (via complex formulas)
5. Resource exhaustion (via complex calculations)

### Mitigation Strategies

1. **No `eval()`**
   - Custom parser implementation
   - Whitelist-based validation
   - No dynamic code execution

2. **Variable Sanitization**
   ```php
   private const ALLOWED_VARIABLES = [
       'value', 'O2', 'threshold', 'constant'
   ];

   // Only replace whitelisted variables
   if (in_array($key, self::ALLOWED_VARIABLES)) {
       $expression = str_replace('$' . $key, (string) $value, $expression);
   }
   ```

3. **Function Whitelist**
   ```php
   private const DANGEROUS_PATTERNS = [
       'eval', 'exec', 'system', 'passthru', 'shell_exec',
       'include', 'require', 'file_get_contents', ...
   ];

   // Check for dangerous patterns
   foreach (self::DANGEROUS_PATTERNS as $pattern) {
       if (str_contains($expressionLower, $pattern)) {
           throw new \InvalidArgumentException("Dangerous content detected");
       }
   }
   ```

4. **Input Validation**
   - Formula length limits
   - Character whitelist
   - Syntax validation

5. **Resource Limits**
   - Job timeout: 120 seconds
   - Max formula complexity check
   - Performance alerts

---

## Testing Strategy

### Unit Tests

**FormulaEvaluationServiceTest.php**:
- Basic arithmetic operations
- Mathematical functions
- Variable injection
- Security (dangerous content rejection)
- Edge cases (division by zero, negative numbers)
- Performance (1000 iterations)

### Feature Tests

**ParameterFormulaTest.php**:
- CRUD operations
- Formula validation
- Formula testing
- Formula history tracking
- Rollback functionality

### Integration Tests

**AggregateSensorDataWithFormulasTest.php**:
- End-to-end aggregation with formulas
- PostgreSQL → MariaDB flow
- Error handling
- Performance testing

---

## Frontend Architecture

### Component Structure

```
Parameters.vue (Main Page)
├── FormulaEditor.vue (Reusable)
│   ├── Real-time validation
│   ├── Variable hints
│   └── Function reference
├── FormulaSandbox.vue (Testing)
│   ├── Test input form
│   ├── Pipeline visualization
│   └── Historical preview
└── FormulaHistoryList.vue (Audit)
    ├── History entries
    ├── Rollback buttons
    └── User attribution
```

### State Management

```typescript
// Reactive state
const editingParameter = ref<Parameter | null>(null)
const validationErrors = ref<ValidationErrors>({})
const activeTab = ref('configuration')

// Event handling
const handleValidation = (formulaType: string, result: ValidationResult) => {
    validationErrors.value[formulaType] = result.errors
}

const handleRollbackSuccess = async () => {
    await fetchParameters()
    // Refresh editing parameter
}
```

### Real-time Validation

```typescript
const validateFormula = debounce(async (formula: string) => {
    const response = await axios.post('/api/v1/parameters/validate-formula', {
        formula,
        formula_type: props.formulaType,
    })

    validationResult.value = response.data
    emit('validate', validationResult.value)
}, 500) // Debounce 500ms
```

---

## Deployment Checklist

### Pre-deployment
- [ ] Run database migrations
- [ ] Register ParameterObserver
- [ ] Deploy API endpoints
- [ ] Deploy frontend components
- [ ] Run tests (`php artisan test`)
- [ ] Check configuration

### Post-deployment
- [ ] Verify formula evaluation works
- [ ] Test aggregation job
- [ ] Monitor performance
- [ ] Check logs for errors
- [ ] Validate UI functionality

### Monitoring
- [ ] Aggregation job duration
- [ ] Formula evaluation time
- [ ] API response times
- [ ] Error rates
- [ ] User feedback

---

## Future Enhancements

### Planned Features
1. **Formula Templates** - Pre-built formulas for common scenarios
2. **Formula Import/Export** - Bulk formula management
3. **Advanced Analytics** - Formula impact reporting
4. **A/B Testing** - Test formulas on production data
5. **Formula Versioning** - Semantic versioning for formulas
6. **Multi-language Support** - Formula syntax variations

### Technical Improvements
1. **Formula Caching** - Cache evaluation results
2. **Parallel Processing** - Process multiple parameters concurrently
3. **GraphQL API** - Alternative API interface
4. **WebSocket Updates** - Real-time formula updates
5. **Machine Learning** - Auto-optimize formulas

---

## Troubleshooting Guide

### Common Issues

#### Issue: Slow aggregation
**Debug**:
```bash
# Check job duration
docker-compose exec daz-app php artisan queue:work --once --verbose

# Check formula complexity
docker-compose exec daz-app php artisan tinker --execute="
  \$p = \App\Models\Parameter::where('code', 'SO2')->first();
  echo \$p->normalize . PHP_EOL;
"
```

**Solution**: Simplify formula or add database indexes

#### Issue: Formula validation fails
**Debug**:
```bash
# Test validation API
curl -X POST http://localhost:8081/api/v1/parameters/validate-formula \
  -H "Content-Type: application/json" \
  -d '{"formula":"$value * 0.95","formula_type":"normalize"}'
```

**Solution**: Check formula syntax, see validation errors

#### Issue: History not tracking
**Debug**:
```php
// Check if observer is registered
dd(Parameter::getObservableEvents());

// Check observer class
dd(app(\App\Observers\ParameterObserver::class));
```

**Solution**: Verify observer registration in AppServiceProvider

---

## References

### External Resources
- [Shunting-yard Algorithm](https://en.wikipedia.org/wiki/Shunting-yard_algorithm)
- [Reverse Polish Notation](https://en.wikipedia.org/wiki/Reverse_Polish_notation)
- [Laravel Service Providers](https://laravel.com/docs/providers)
- [Vue 3 Composition API](https://vuejs.org/guide/extras/composition-api-faq.html)

### Internal Documentation
- [CLAUDE.md](../../CLAUDE.md) - Project structure and guidelines
- [PARAMETER_FORMULAS_GUIDE.md](./PARAMETER_FORMULAS_GUIDE.md) - User guide
- [README.md](../../README.md) - Project overview

---

**Last Updated**: 2026-03-10
**Version**: 1.0.0
**Maintained By**: DAZ Development Team
