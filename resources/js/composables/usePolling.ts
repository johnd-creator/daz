import { onUnmounted, ref } from 'vue';

export function usePolling(callback: () => void | Promise<void>, interval: number = 5000) {
    const isActive = ref(true);
    const isRunning = ref(false);
    let timer: ReturnType<typeof setTimeout> | null = null;

    const clearTimer = () => {
        if (!timer) {
            return;
        }

        clearTimeout(timer);
        timer = null;
    };

    const scheduleNextTick = () => {
        clearTimer();

        if (!isActive.value) {
            return;
        }

        timer = setTimeout(async () => {
            if (!isActive.value || isRunning.value) {
                scheduleNextTick();
                return;
            }

            isRunning.value = true;
            try {
                await callback();
            } finally {
                isRunning.value = false;
                scheduleNextTick();
            }
        }, interval);
    };

    const start = () => {
        isActive.value = true;
        scheduleNextTick();
    };

    const stop = () => {
        isActive.value = false;
        clearTimer();
    };

    const resume = () => {
        if (!isActive.value) {
            start();
        }
    };

    onUnmounted(() => {
        stop();
    });

    start();

    return {
        isActive,
        isRunning,
        start,
        stop,
        resume,
    };
}
