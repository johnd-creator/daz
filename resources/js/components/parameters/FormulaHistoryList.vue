<script setup lang="ts">
/**
 * Formula History List Component
 *
 * KONSEP: Display audit trail of formula changes.
 * Use case: View history dan rollback ke previous version.
 */

import axios from 'axios'
import { ref, onMounted } from 'vue'

interface Props {
  parameterId: number
}

interface HistoryEntry {
  id: number
  snapshot: {
    normalize?: string
    adjust?: string
    constant?: number
    correction?: boolean
    formula?: string
  }
  change_reason?: string
  created_at: string
  user?: {
    id: number
    name: string
    email: string
  }
  ip_address?: string
}

const props = defineProps<Props>()

// State
const history = ref<HistoryEntry[]>([])
const isLoading = ref(false)
const error = ref<string | null>(null)
const selectedHistoryId = ref<number | null>(null)
const isRollingBack = ref(false)

// Methods
const loadHistory = async () => {
  if (!props.parameterId) {
    return
  }

  isLoading.value = true
  error.value = null

  try {
    const response = await axios.get(`/api/v1/parameters/${props.parameterId}/formula-history`, {
      params: {
        limit: 50,
      },
    })

    if (response.data.success) {
      history.value = response.data.data
    } else {
      error.value = 'Failed to load history'
    }
  } catch (err) {
    console.error('Load history error:', err)
    error.value = 'Failed to load history. Please try again.'
  } finally {
    isLoading.value = false
  }
}

const rollbackTo = async (historyId: number) => {
  if (!confirm('Are you sure you want to rollback to this version? This will create a new history entry.')) {
    return
  }

  const reason = prompt('Enter reason for rollback (optional):', 'Rolling back to previous version')

  isRollingBack.value = true

  try {
    const response = await axios.post(`/api/v1/parameters/${props.parameterId}/rollback-formula`, {
      history_id: historyId,
      change_reason: reason || undefined,
    })

    if (response.data.success) {
      alert('Formula rolled back successfully!')
      // Reload history untuk fetch latest entry
      await loadHistory()
      // Emit event untuk parent refresh
      emit('rollback-success')
    } else {
      alert(`Rollback failed: ${response.data.error}`)
    }
  } catch (err) {
    console.error('Rollback error:', err)
    alert('Rollback failed. Please check console for details.')
  } finally {
    isRollingBack.value = false
  }
}

const showSnapshotDetails = (entry: HistoryEntry) => {
  const snapshot = entry.snapshot
  let details = `Formula Snapshot (Created: ${new Date(entry.created_at).toLocaleString()})\n\n`

  if (snapshot.normalize) {
    details += `Normalize: ${snapshot.normalize}\n`
  }
  if (snapshot.adjust) {
    details += `Adjust: ${snapshot.adjust}\n`
  }
  if (snapshot.constant !== undefined && snapshot.constant !== null) {
    details += `Constant: ${snapshot.constant}\n`
  }
  if (snapshot.correction !== undefined) {
    details += `Correction: ${snapshot.correction ? 'Yes' : 'No'}\n`
  }
  if (snapshot.formula) {
    details += `Formula: ${snapshot.formula}\n`
  }

  if (entry.change_reason) {
    details += `\nReason: ${entry.change_reason}`
  }

  if (entry.user) {
    details += `\nChanged by: ${entry.user.name} (${entry.user.email})`
  }

  if (entry.ip_address) {
    details += `\nIP: ${entry.ip_address}`
  }

  alert(details)
}

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleString()
}

const formatSnapshot = (snapshot: HistoryEntry['snapshot']) => {
  const parts: string[] = []

  if (snapshot.normalize) {
    parts.push(`normalize: ${snapshot.normalize}`)
  }
  if (snapshot.adjust) {
    parts.push(`adjust: ${snapshot.adjust}`)
  }
  if (snapshot.constant !== undefined && snapshot.constant !== null) {
    parts.push(`constant: ${snapshot.constant}`)
  }
  if (snapshot.correction !== undefined) {
    parts.push(`correction: ${snapshot.correction}`)
  }
  if (snapshot.formula) {
    parts.push(`formula: ${snapshot.formula}`)
  }

  return parts.join(', ')
}

// Emits
const emit = defineEmits<{
  'rollback-success': []
}>()

// Lifecycle
onMounted(() => {
  loadHistory()
})

// Expose methods untuk parent access
defineExpose({
  loadHistory,
})
</script>

<template>
  <div class="formula-history-list">
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-lg font-semibold text-gray-900">Formula Change History</h3>
      <button
        @click="loadHistory"
        :disabled="isLoading"
        class="text-sm text-blue-600 hover:text-blue-700 disabled:text-gray-400"
      >
        <span v-if="isLoading">Loading...</span>
        <span v-else>Refresh</span>
      </button>
    </div>

    <!-- Error State -->
    <div v-if="error" class="bg-red-50 border border-red-200 rounded-md p-4 mb-4">
      <p class="text-sm text-red-600">{{ error }}</p>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading && history.length === 0" class="text-center py-8">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
      <p class="mt-2 text-sm text-gray-600">Loading history...</p>
    </div>

    <!-- Empty State -->
    <div v-if="!isLoading && history.length === 0" class="bg-gray-50 border border-gray-200 rounded-md p-8 text-center">
      <svg class="mx-auto h-12 w-12 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
      </svg>
      <h3 class="mt-2 text-sm font-medium text-gray-900">No History Available</h3>
      <p class="mt-1 text-sm text-gray-500">
        No formula changes have been recorded yet.
      </p>
    </div>

    <!-- History List -->
    <div v-else class="space-y-3">
      <div
        v-for="(entry, index) in history"
        :key="entry.id"
        class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
      >
        <div class="flex items-start justify-between">
          <!-- History Info -->
          <div class="flex-grow">
            <div class="flex items-center space-x-2">
              <span class="inline-flex items-center px-2 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded">
                #{{ history.length - index }}
              </span>
              <span class="text-sm text-gray-500">{{ formatDate(entry.created_at) }}</span>
            </div>

            <!-- Snapshot Summary -->
            <div class="mt-2 text-sm text-gray-700 font-mono bg-gray-50 p-2 rounded">
              {{ formatSnapshot(entry.snapshot) }}
            </div>

            <!-- Metadata -->
            <div class="mt-2 flex items-center space-x-4 text-xs text-gray-500">
              <span v-if="entry.user">
                <svg class="inline h-3 w-3 mr-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                </svg>
                {{ entry.user.name }}
              </span>
              <span v-if="entry.ip_address">
                <svg class="inline h-3 w-3 mr-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                </svg>
                {{ entry.ip_address }}
              </span>
              <span v-if="entry.change_reason">
                <svg class="inline h-3 w-3 mr-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
                {{ entry.change_reason }}
              </span>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex items-center space-x-2 ml-4">
            <button
              @click="showSnapshotDetails(entry)"
              class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded"
              title="View details"
            >
              <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
            </button>

            <button
              @click="rollbackTo(entry.id)"
              :disabled="isRollingBack"
              class="px-3 py-1 text-xs font-medium text-blue-600 hover:text-blue-700 hover:bg-blue-50 rounded border border-blue-200 disabled:opacity-50 disabled:cursor-not-allowed"
              title="Rollback to this version"
            >
              <span v-if="isRollingBack && selectedHistoryId === entry.id">Rolling back...</span>
              <span v-else>Rollback</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Info Note -->
    <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
      <div class="flex">
        <svg class="h-5 w-5 text-blue-400 mr-2 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
        </svg>
        <div class="text-sm text-blue-700">
          <p class="font-medium">About Formula History</p>
          <p class="mt-1">
            Every formula change is automatically tracked. You can rollback to any previous version.
            Rollback creates a new history entry, so you can always undo changes.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.formula-history-list {
  @apply w-full;
}
</style>
