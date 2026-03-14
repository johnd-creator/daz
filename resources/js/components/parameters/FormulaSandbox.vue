<script setup lang="ts">
/**
 * Formula Sandbox Component
 *
 * KONSEP: Interactive testing environment untuk parameter formulas.
 * Use case: Test formulas dengan sample values sebelum apply.
 */

import axios from 'axios'
import { ref, computed, watch } from 'vue'

interface Props {
  parameterId: number
  formulas: {
    normalize?: string
    adjust?: string
    constant?: number
    correction?: boolean
    formula?: string
  }
}

interface PipelineStep {
  name: string
  formula: string
  input: number
  output: number
}

interface TestResult {
  original: number
  result: number
  steps: PipelineStep[]
}

const props = defineProps<Props>()

// State
const testValue = ref(100)
const contextO2 = ref(7)
const contextThreshold = ref(500)
const contextConstant = ref(props.formulas.constant || 0)
const isTesting = ref(false)
const testResult = ref<TestResult | null>(null)
const historicalData = ref<any[]>([])
const isLoadingHistorical = ref(false)

// Computed
const hasFormulas = computed(() => {
  return !!(props.formulas.normalize ||
           props.formulas.adjust ||
           props.formulas.formula ||
           props.formulas.correction)
})

// Methods
const runTest = async () => {
  if (!props.parameterId) {
    alert('Parameter ID is required')
    return
  }

  isTesting.value = true
  testResult.value = null

  try {
    const response = await axios.post(`/api/v1/parameters/${props.parameterId}/test-formula`, {
      value: testValue.value,
      context: {
        O2: contextO2.value,
        threshold: contextThreshold.value,
        constant: contextConstant.value,
      },
    })

    if (response.data.success) {
      testResult.value = {
        original: response.data.original,
        result: response.data.result,
        steps: [], // Steps could be added by backend if needed
      }
    } else {
      alert(`Test failed: ${response.data.error}`)
    }
  } catch (error) {
    console.error('Formula test error:', error)
    alert('Test failed. Please check console for details.')
  } finally {
    isTesting.value = false
  }
}

const loadHistoricalPreview = async () => {
  if (!props.parameterId) {
    return
  }

  isLoadingHistorical.value = true
  historicalData.value = []

  try {
    const response = await axios.get(`/api/v1/parameters/${props.parameterId}/preview-formula`, {
      params: {
        sample_size: 50,
      },
    })

    if (response.data.success) {
      historicalData.value = response.data.samples || []
    }
  } catch (error) {
    console.error('Load historical data error:', error)
  } finally {
    isLoadingHistorical.value = false
  }
}

const runBatchTest = () => {
  if (historicalData.value.length === 0) {
    alert('No historical data available for batch test')
    return
  }

  // Calculate statistics dari historical preview
  const differences = historicalData.value.map((item: any) => item.difference)
  const avgDifference = differences.reduce((a, b) => a + b, 0) / differences.length
  const minDifference = Math.min(...differences)
  const maxDifference = Math.max(...differences)

  alert(`Historical Impact Analysis (50 samples):\n` +
        `Average Change: ${avgDifference.toFixed(2)}\n` +
        `Min Change: ${minDifference.toFixed(2)}\n` +
        `Max Change: ${maxDifference.toFixed(2)}`)
}

// Watch untuk formulas changes
watch(() => props.formulas, () => {
  contextConstant.value = props.formulas.constant || 0
}, { deep: true })

// Load historical data on mount
loadHistoricalPreview()
</script>

<template>
  <div class="formula-sandbox space-y-6">
    <!-- Test Input Section -->
    <div class="bg-white rounded-lg shadow p-6">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">Formula Test</h3>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Test Value Input -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Test Value
          </label>
          <input
            v-model.number="testValue"
            type="number"
            step="0.01"
            class="w-full px-3 py-2 border border-gray-300 rounded-md"
            placeholder="Enter test value"
          />
        </div>

        <!-- Context: O2 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            O2 Context (for correction)
          </label>
          <input
            v-model.number="contextO2"
            type="number"
            step="0.1"
            class="w-full px-3 py-2 border border-gray-300 rounded-md"
            placeholder="O2 value"
          />
        </div>

        <!-- Context: Threshold -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Threshold
          </label>
          <input
            v-model.number="contextThreshold"
            type="number"
            step="0.01"
            class="w-full px-3 py-2 border border-gray-300 rounded-md"
            placeholder="Threshold value"
          />
        </div>

        <!-- Context: Constant -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Constant Offset
          </label>
          <input
            v-model.number="contextConstant"
            type="number"
            step="0.01"
            class="w-full px-3 py-2 border border-gray-300 rounded-md"
            placeholder="Constant value"
          />
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="mt-4 flex space-x-3">
        <button
          @click="runTest"
          :disabled="isTesting || !hasFormulas"
          class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
        >
          <span v-if="isTesting">Testing...</span>
          <span v-else>Run Test</span>
        </button>

        <button
          @click="runBatchTest"
          :disabled="historicalData.length === 0"
          class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
        >
          Batch Test (Historical)
        </button>

        <button
          @click="loadHistoricalPreview"
          :disabled="isLoadingHistorical"
          class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 disabled:bg-gray-400 disabled:cursor-not-allowed"
        >
          <span v-if="isLoadingHistorical">Loading...</span>
          <span v-else>Reload Historical Data</span>
        </button>
      </div>
    </div>

    <!-- Test Result Section -->
    <div v-if="testResult" class="bg-white rounded-lg shadow p-6">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">Test Result</h3>

      <!-- Result Summary -->
      <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <p class="text-sm text-gray-600">Original Value</p>
            <p class="text-2xl font-bold text-gray-900">{{ testResult.original.toFixed(2) }}</p>
          </div>
          <div>
            <p class="text-sm text-gray-600">Final Result</p>
            <p class="text-2xl font-bold text-blue-600">{{ testResult.result.toFixed(2) }}</p>
          </div>
        </div>
        <div class="mt-3 pt-3 border-t border-blue-200">
          <p class="text-sm text-gray-600">Difference</p>
          <p class="text-lg font-semibold" :class="(testResult.result - testResult.original) >= 0 ? 'text-green-600' : 'text-red-600'">
            {{ (testResult.result - testResult.original).toFixed(2) }}
            <span class="text-sm text-gray-500">
              ({{ ((testResult.result - testResult.original) / testResult.original * 100).toFixed(2) }}%)
            </span>
          </p>
        </div>
      </div>

      <!-- Pipeline Visualization -->
      <div v-if="testResult.steps.length > 0" class="space-y-3">
        <h4 class="text-sm font-medium text-gray-700">Formula Pipeline</h4>

        <div class="space-y-2">
          <div
            v-for="(step, index) in testResult.steps"
            :key="index"
            class="flex items-center space-x-3 p-3 bg-gray-50 rounded-md"
          >
            <div class="flex-shrink-0 w-24 text-sm font-medium text-gray-700">
              {{ step.name }}
            </div>
            <div class="flex-shrink-0 text-gray-400">
              →
            </div>
            <div class="flex-grow font-mono text-sm text-gray-600">
              {{ step.formula || 'N/A' }}
            </div>
            <div class="flex-shrink-0 text-sm">
              <span class="text-gray-500">{{ step.input.toFixed(2) }}</span>
              <span class="mx-1 text-gray-400">→</span>
              <span class="font-semibold text-blue-600">{{ step.output.toFixed(2) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Historical Data Preview Section -->
    <div v-if="historicalData.length > 0" class="bg-white rounded-lg shadow p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-900">Historical Data Preview</h3>
        <span class="text-sm text-gray-500">{{ historicalData.length }} samples</span>
      </div>

      <!-- Stats Summary -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="bg-gray-50 rounded-md p-3">
          <p class="text-xs text-gray-600">Avg Change</p>
          <p class="text-lg font-semibold text-gray-900">
            {{
              (historicalData.reduce((sum, item) => sum + item.difference, 0) / historicalData.length).toFixed(2)
            }}
          </p>
        </div>
        <div class="bg-gray-50 rounded-md p-3">
          <p class="text-xs text-gray-600">Min Change</p>
          <p class="text-lg font-semibold text-red-600">
            {{ Math.min(...historicalData.map(item => item.difference)).toFixed(2) }}
          </p>
        </div>
        <div class="bg-gray-50 rounded-md p-3">
          <p class="text-xs text-gray-600">Max Change</p>
          <p class="text-lg font-semibold text-green-600">
            {{ Math.max(...historicalData.map(item => item.difference)).toFixed(2) }}
          </p>
        </div>
      </div>

      <!-- Sample Table -->
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Timestamp</th>
              <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Raw</th>
              <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Processed</th>
              <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Diff</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="(item, index) in historicalData.slice(0, 10)" :key="index">
              <td class="px-4 py-2 text-sm text-gray-900">{{ item.timestamp }}</td>
              <td class="px-4 py-2 text-sm text-right text-gray-600">{{ item.raw_value.toFixed(2) }}</td>
              <td class="px-4 py-2 text-sm text-right font-medium text-blue-600">{{ item.processed_value.toFixed(2) }}</td>
              <td class="px-4 py-2 text-sm text-right" :class="item.difference >= 0 ? 'text-green-600' : 'text-red-600'">
                {{ item.difference.toFixed(2) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <p v-if="historicalData.length > 10" class="mt-2 text-xs text-gray-500 text-center">
        Showing 10 of {{ historicalData.length }} samples
      </p>
    </div>

    <!-- Empty State -->
    <div v-if="!hasFormulas" class="bg-yellow-50 border border-yellow-200 rounded-md p-6 text-center">
      <svg class="mx-auto h-12 w-12 text-yellow-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
      <h3 class="mt-2 text-sm font-medium text-gray-900">No Formulas Configured</h3>
      <p class="mt-1 text-sm text-gray-500">
        Add at least one formula (normalize, adjust, or correction) to enable testing.
      </p>
    </div>
  </div>
</template>

<style scoped>
.formula-sandbox {
  @apply w-full;
}
</style>
