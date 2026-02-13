import { ref, watch, onMounted } from "vue";

type Theme = "light" | "dark" | "system";

const theme = ref<Theme>("system");
const isDark = ref(false);

const getSystemPreference = (): boolean => {
    if (typeof window === "undefined") return false;
    return window.matchMedia("(prefers-color-scheme: dark)").matches;
};

const applyTheme = () => {
    const shouldBeDark =
        theme.value === "dark" ||
        (theme.value === "system" && getSystemPreference());
    isDark.value = shouldBeDark;

    if (typeof document !== "undefined") {
        document.documentElement.classList.toggle("dark", shouldBeDark);
    }
};

const initTheme = () => {
    if (typeof localStorage !== "undefined") {
        const stored = localStorage.getItem("theme") as Theme | null;
        if (stored && ["light", "dark", "system"].includes(stored)) {
            theme.value = stored;
        }
    }
    applyTheme();

    // Listen for system preference changes
    if (typeof window !== "undefined") {
        window
            .matchMedia("(prefers-color-scheme: dark)")
            .addEventListener("change", () => {
                if (theme.value === "system") {
                    applyTheme();
                }
            });
    }
};

export function useDarkMode() {
    onMounted(() => {
        initTheme();
    });

    watch(theme, (newTheme) => {
        if (typeof localStorage !== "undefined") {
            localStorage.setItem("theme", newTheme);
        }
        applyTheme();
    });

    const setTheme = (newTheme: Theme) => {
        theme.value = newTheme;
    };

    const toggleDark = () => {
        if (theme.value === "system") {
            theme.value = isDark.value ? "light" : "dark";
        } else {
            theme.value = theme.value === "dark" ? "light" : "dark";
        }
    };

    const cycleTheme = () => {
        const themes: Theme[] = ["light", "dark", "system"];
        const currentIndex = themes.indexOf(theme.value);
        theme.value = themes[(currentIndex + 1) % themes.length];
    };

    return {
        theme,
        isDark,
        setTheme,
        toggleDark,
        cycleTheme,
    };
}
