<template>
    <div
        class="absolute inset-0 w-full h-full pointer-events-none rounded-2xl overflow-hidden"
    >
        <!-- Light mode background -->
        <svg
            class="absolute inset-0 w-full h-full dark:hidden"
            viewBox="0 0 1200 800"
            preserveAspectRatio="xMidYMid slice"
        >
            <defs>
                <filter id="blur-filter-light">
                    <feGaussianBlur in="SourceGraphic" stdDeviation="8" />
                </filter>

                <pattern
                    id="dots-light"
                    x="0"
                    y="0"
                    width="30"
                    height="30"
                    patternUnits="userSpaceOnUse"
                >
                    <circle
                        cx="15"
                        cy="15"
                        r="1.5"
                        fill="rgba(0, 0, 0, 0.25)"
                    />
                </pattern>

                <pattern
                    id="diagonal-dots-light"
                    x="0"
                    y="0"
                    width="40"
                    height="40"
                    patternUnits="userSpaceOnUse"
                    patternTransform="rotate(-45)"
                >
                    <circle
                        cx="20"
                        cy="20"
                        r="1.2"
                        fill="rgba(0, 0, 0, 0.28)"
                    />
                    <circle cx="0" cy="0" r="1.2" fill="rgba(0, 0, 0, 0.28)" />
                    <circle
                        cx="40"
                        cy="40"
                        r="1.2"
                        fill="rgba(0, 0, 0, 0.28)"
                    />
                    <circle cx="0" cy="40" r="1.2" fill="rgba(0, 0, 0, 0.28)" />
                    <circle cx="40" cy="0" r="1.2" fill="rgba(0, 0, 0, 0.28)" />
                </pattern>

                <radialGradient id="blur-circle-light-1" cx="30%" cy="30%">
                    <stop offset="0%" stop-color="rgba(0, 0, 0, 0.35)" />
                    <stop offset="100%" stop-color="rgba(0, 0, 0, 0)" />
                </radialGradient>

                <radialGradient id="blur-circle-light-2" cx="40%" cy="40%">
                    <stop offset="0%" stop-color="rgba(0, 0, 0, 0.30)" />
                    <stop offset="100%" stop-color="rgba(0, 0, 0, 0)" />
                </radialGradient>

                <radialGradient id="blur-circle-light-3" cx="35%" cy="35%">
                    <stop offset="0%" stop-color="rgba(0, 0, 0, 0.32)" />
                    <stop offset="100%" stop-color="rgba(0, 0, 0, 0)" />
                </radialGradient>
            </defs>

            <rect width="1200" height="800" fill="#f8f8f8" />
            <rect
                width="1200"
                height="800"
                fill="url(#diagonal-dots-light)"
                opacity="0.7"
            />
            <rect
                width="1200"
                height="800"
                fill="url(#dots-light)"
                opacity="0.4"
            />
            <circle
                cx="300"
                cy="150"
                r="200"
                fill="url(#blur-circle-light-1)"
                opacity="0.5"
                filter="url(#blur-filter-light)"
            />
            <circle
                cx="900"
                cy="250"
                r="250"
                fill="url(#blur-circle-light-2)"
                opacity="0.45"
                filter="url(#blur-filter-light)"
            />
            <circle
                cx="150"
                cy="550"
                r="220"
                fill="url(#blur-circle-light-3)"
                opacity="0.4"
                filter="url(#blur-filter-light)"
            />
            <circle
                cx="1000"
                cy="600"
                r="280"
                fill="url(#blur-circle-light-1)"
                opacity="0.42"
                filter="url(#blur-filter-light)"
            />
            <circle
                cx="600"
                cy="700"
                r="240"
                fill="url(#blur-circle-light-2)"
                opacity="0.38"
                filter="url(#blur-filter-light)"
            />
        </svg>

        <!-- Dark mode background -->
        <svg
            class="absolute inset-0 w-full h-full hidden dark:block"
            viewBox="0 0 1200 800"
            preserveAspectRatio="xMidYMid slice"
        >
            <defs>
                <filter id="blur-filter-dark">
                    <feGaussianBlur in="SourceGraphic" stdDeviation="8" />
                </filter>

                <pattern
                    id="dots-dark"
                    x="0"
                    y="0"
                    width="30"
                    height="30"
                    patternUnits="userSpaceOnUse"
                >
                    <circle
                        cx="15"
                        cy="15"
                        r="1.5"
                        fill="rgba(255, 255, 255, 0.15)"
                    />
                </pattern>

                <pattern
                    id="diagonal-dots-dark"
                    x="0"
                    y="0"
                    width="40"
                    height="40"
                    patternUnits="userSpaceOnUse"
                    patternTransform="rotate(-45)"
                >
                    <circle
                        cx="20"
                        cy="20"
                        r="1.2"
                        fill="rgba(255, 255, 255, 0.12)"
                    />
                    <circle
                        cx="0"
                        cy="0"
                        r="1.2"
                        fill="rgba(255, 255, 255, 0.12)"
                    />
                    <circle
                        cx="40"
                        cy="40"
                        r="1.2"
                        fill="rgba(255, 255, 255, 0.12)"
                    />
                    <circle
                        cx="0"
                        cy="40"
                        r="1.2"
                        fill="rgba(255, 255, 255, 0.12)"
                    />
                    <circle
                        cx="40"
                        cy="0"
                        r="1.2"
                        fill="rgba(255, 255, 255, 0.12)"
                    />
                </pattern>

                <radialGradient id="blur-circle-dark-1" cx="30%" cy="30%">
                    <stop offset="0%" stop-color="rgba(99, 102, 241, 0.15)" />
                    <stop offset="100%" stop-color="rgba(0, 0, 0, 0)" />
                </radialGradient>

                <radialGradient id="blur-circle-dark-2" cx="40%" cy="40%">
                    <stop offset="0%" stop-color="rgba(139, 92, 246, 0.12)" />
                    <stop offset="100%" stop-color="rgba(0, 0, 0, 0)" />
                </radialGradient>

                <radialGradient id="blur-circle-dark-3" cx="35%" cy="35%">
                    <stop offset="0%" stop-color="rgba(59, 130, 246, 0.12)" />
                    <stop offset="100%" stop-color="rgba(0, 0, 0, 0)" />
                </radialGradient>
            </defs>

            <rect width="1200" height="800" fill="#111827" />
            <rect
                width="1200"
                height="800"
                fill="url(#diagonal-dots-dark)"
                opacity="0.7"
            />
            <rect
                width="1200"
                height="800"
                fill="url(#dots-dark)"
                opacity="0.4"
            />
            <circle
                cx="300"
                cy="150"
                r="200"
                fill="url(#blur-circle-dark-1)"
                opacity="0.6"
                filter="url(#blur-filter-dark)"
            />
            <circle
                cx="900"
                cy="250"
                r="250"
                fill="url(#blur-circle-dark-2)"
                opacity="0.5"
                filter="url(#blur-filter-dark)"
            />
            <circle
                cx="150"
                cy="550"
                r="220"
                fill="url(#blur-circle-dark-3)"
                opacity="0.5"
                filter="url(#blur-filter-dark)"
            />
            <circle
                cx="1000"
                cy="600"
                r="280"
                fill="url(#blur-circle-dark-1)"
                opacity="0.5"
                filter="url(#blur-filter-dark)"
            />
            <circle
                cx="600"
                cy="700"
                r="240"
                fill="url(#blur-circle-dark-2)"
                opacity="0.4"
                filter="url(#blur-filter-dark)"
            />
        </svg>
    </div>
</template>
