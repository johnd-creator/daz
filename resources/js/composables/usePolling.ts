import { onUnmounted, ref } from 'vue';

export function usePolling(callback: () => void | Promise<void>, interval: number = 5000) {
    const isActive = ref(true);
    let timer: ReturnType<typeof setInterval> | null = null;

    const start = () => {
        if (timer) {
            clearInterval(timer);
        }

        timer = setInterval(async () => {
            if (isActive.value) {
                await callback();
            }
        }, interval);
    };

    const stop = () => {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
        isActive.value = false;
    };

    const resume = () => {
        if (!isActive.value) {
            isActive.value = true;
            start();
        }
    };

    onUnmounted(() => {
        stop();
    });

    start();

    return {
        isActive,
        start,
        stop,
        resume,
    };
}