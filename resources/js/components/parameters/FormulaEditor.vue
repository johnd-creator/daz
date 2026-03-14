<script setup lang="ts">
/**
 * Formula Editor Component
 *
 * KONSEP: Component untuk edit formula dengan real-time validation.
 * Use case: Parameter formula editor di Settings page.
 */

import axios from 'axios'
import { debounce } from 'lodash-es'
import { ref, computed, watch } from 'vue'

interface Props {
  modelValue: string        // v-model untuk formula
  label: string              // Label untuk input field
  formulaType: 'normalize' | 'adjust' | 'correction' | 'formula'
  parameterId?: number       // Untuk test formula
  placeholder?: string
  disabled?: boolean
}

interface PropsEmits {
  (e: 'update:modelValue', value: string): void
  (e: 'validate', result: ValidationResult): void
}

interface ValidationResult {
  valid: boolean
  errors: string[]
  warnings: string[]
  normalized_formula: string
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Enter formula (e.g., $value * 0.95 + 5)',
  disabled: false,
})

const emit = defineEmits<PropsEmits>()

// State
const isValidating = ref(false)
const validationResult = ref<ValidationResult>({
  valid: true,
  errors: [],
  warnings: [],
  normalized_formula: '',
})

// Computed
const hasErrors = computed(() => validationResult.value.errors.length > 0)
const hasWarnings = computed(() => validationResult.value.warnings.length > 0)
const validationClass = computed(() => {
  if (isValidating.value) return 'border-yellow-400'
  if (hasErrors.value) return 'border-red-500'
  if (hasWarnings.value) return 'border-yellow-500'
  if (validationResult.value.valid && props.modelValue) return 'border-green-500'
  return 'border-gray-300'
})

// Variable hints berdasarkan formula type
const variableHints = computed(() => {
  const baseHints = [
    { name: '$value', description: 'Current sensor value' },
  ]

  if (props.formulaType === 'correction') {
    baseHints.push({ name: '$O2', description: 'Oxygen value for reference correction' })
  }

  baseHints.push(
    { name: '$threshold', description: 'Parameter threshold value' },
    { name: '$constant', description: 'Constant offset value' }
  )

  return baseHints
})

// Function reference
const functionReference = [
  { name: 'abs(x)', description: 'Absolute value' },
  { name: 'min(a,b)', description: 'Minimum of two values' },
  { name: 'max(a,b)', description: 'Maximum of two values' },
  { name: 'round(x)', description: 'Round to nearest integer' },
  { name: 'ceil(x)', description: 'Round up to integer' },
  { name: 'floor(x)', description: 'Round down to integer' },
  { name: 'sqrt(x)', description: 'Square root' },
  { name: 'pow(x,n)', description: 'Power (x^n)' },
  { name: 'log(x)', description: 'Natural logarithm' },
  { name: 'log10(x)', description: 'Base 10 logarithm' },
]

// Methods
const validateFormula = debounce(async (formula: string) => {
  if (!formula || formula.trim() === '') {
    validationResult.value = {
      valid: true,
      errors: [],
      warnings: [],
      normalized_formula: '',
    }
    emit('validate', validationResult.value)
    return
  }

  isValidating.value = true

  try {
    const response = await axios.post('/api/v1/parameters/validate-formula', {
      formula,
      formula_type: props.formulaType,
    })

    validationResult.value = response.data
    emit('validate', validationResult.value)
  } catch (error) {
    console.error('Formula validation error:', error)
    validationResult.value = {
      valid: false,
      errors: ['Validation failed. Please check your formula.'],
      warnings: [],
      normalized_formula: '',
    }
  } finally {
    isValidating.value = false
  }
}, 500)

const showVariableHint = (variable: { name: string, description: string }) => {
  // Di implementasi nyata, bisa ditampilkan sebagai tooltip atau modal
  console.log(`${variable.name}: ${variable.description}`)
}

const showFunctionReference = (func: { name: string, description: string }) => {
  // Di implementasi nyata, bisa ditampilkan sebagai tooltip atau modal
  console.log(`${func.name}: ${func.description}`)
}

// Watch untuk model value changes
watch(() => props.modelValue, (newValue) => {
  validateFormula(newValue)
}, { immediate: true })

// Test formula button (optional)
const testFormula = async () => {
  if (!props.parameterId) {
    alert('Parameter ID is required for testing formula')
    return
  }

  const testValue = prompt('Enter test value:', '100')
  if (!testValue) return

  try {
    const response = await axios.post(`/api/v1/parameters/${props.parameterId}/test-formula`, {
      value: parseFloat(testValue),
      context: { O2: 7 },
    })

    if (response.data.success) {
      alert(`Formula test result:\nInput: ${response.data.original}\nOutput: ${response.data.result}`)
    } else {
      alert(`Formula test failed:\n${response.data.error}`)
    }
  } catch (error) {
    console.error('Formula test error:', error)
    alert('Formula test failed. Please check console for details.')
  }
}
</script>

<template>
  <div class="formula-editor">
    <!-- Label -->
    <label class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
    </label>

    <!-- Input Group -->
    <div class="relative">
      <textarea
        :value="modelValue"
        @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        :placeholder="placeholder"
        :disabled="disabled"
        class="w-full px-3 py-2 border-2 rounded-md font-mono text-sm resize-y"
        :class="[
          validationClass,
          disabled ? 'bg-gray-100 cursor-not-allowed' : 'bg-white'
        ]"
        rows="3"
      />

      <!-- Validation Status Indicator -->
      <div class="absolute right-2 top-2 flex items-center space-x-2">
        <!-- Loading Indicator -->
        <div v-if="isValidating" class="text-yellow-500">
          <svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
        </div>

        <!-- Success Indicator -->
        <div v-else-if="validationResult.valid && modelValue && !hasErrors" class="text-green-500">
          <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
          </svg>
        </div>

        <!-- Error Indicator -->
        <div v-else-if="hasErrors" class="text-red-500">
          <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
          </svg>
        </div>
      </div>
    </div>

    <!-- Validation Messages -->
    <div v-if="hasErrors || hasWarnings" class="mt-2 space-y-1">
      <!-- Errors -->
      <div v-for="error in validationResult.errors" :key="error" class="flex items-start text-sm text-red-600">
        <svg class="h-4 w-4 mr-1 mt-0.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
        </svg>
        <span>{{ error }}</span>
      </div>

      <!-- Warnings -->
      <div v-for="warning in validationResult.warnings" :key="warning" class="flex items-start text-sm text-yellow-600">
        <svg class="h-4 w-4 mr-1 mt-0.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
        </svg>
        <span>{{ warning }}</span>
      </div>
    </div>

    <!-- Variable Hints -->
    <div class="mt-3">
      <button
        @click="testFormula"
        :disabled="!parameterId || !validationResult.valid"
        class="text-sm text-blue-600 hover:text-blue-700 disabled:text-gray-400 disabled:cursor-not-allowed"
      >
        Test Formula
      </button>

      <div class="mt-2">
        <p class="text-xs text-gray-500 mb-1">Available variables:</p>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="variable in variableHints"
            :key="variable.name"
            @click="showVariableHint(variable)"
            class="inline-flex items-center px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded cursor-help hover:bg-gray-200"
            :title="variable.description"
          >
            {{ variable.name }}
          </span>
        </div>
      </div>

      <div class="mt-2">
        <p class="text-xs text-gray-500 mb-1">Available functions:</p>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="func in functionReference"
            :key="func.name"
            @click="showFunctionReference(func)"
            class="inline-flex items-center px-2 py-1 bg-blue-50 text-blue-700 text-xs rounded cursor-help hover:bg-blue-100"
            :title="func.description"
          >
            {{ func.name }}
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.formula-editor {
  @apply w-full;
}

textarea {
  font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
}
</style>
