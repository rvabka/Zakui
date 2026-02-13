<?php

/**
 * Onboarding Configuration
 *
 * Struktura pytań ankiety on-boardingowej.
 * Każde pytanie mapuje się na preferencje użytkownika.
 */

return [
    'questions' => [
        [
            'id' => 'goal',
            'title' => 'Jaki jest Twój główny cel nauki?',
            'subtitle' => 'Pomoże nam to dostosować treści do Twoich potrzeb',
            'options' => [
                [
                    'value' => 'exam',
                    'label' => 'Egzamin na już! 📚',
                    'description' => 'Mam konkretny termin i muszę się skupić',
                    'icon' => 'clock',
                ],
                [
                    'value' => 'exploration',
                    'label' => 'Ciekawska eksploracja 🔍',
                    'description' => 'Uczę się dla przyjemności, bez presji',
                    'icon' => 'compass',
                ],
                [
                    'value' => 'career',
                    'label' => 'Rozwój zawodowy 💼',
                    'description' => 'Chcę rozwinąć umiejętności w pracy',
                    'icon' => 'briefcase',
                ],
                [
                    'value' => 'hobby',
                    'label' => 'Nowe hobby 🎨',
                    'description' => 'Odkrywam nową pasję',
                    'icon' => 'palette',
                ],
            ],
        ],
        [
            'id' => 'time',
            'title' => 'Ile czasu możesz poświęcić na naukę?',
            'subtitle' => 'Dostosujemy długość materiałów',
            'options' => [
                [
                    'value' => 'plenty',
                    'label' => 'Mam dużo czasu ⏰',
                    'description' => 'Mogę poświęcić godziny na naukę',
                    'icon' => 'hourglass',
                ],
                [
                    'value' => 'rush',
                    'label' => 'Uczę się w biegu 🏃',
                    'description' => '5-15 minut dziennie to maks',
                    'icon' => 'zap',
                ],
                [
                    'value' => 'weekends',
                    'label' => 'Głównie weekendy 📅',
                    'description' => 'W tygodniu mam mało czasu',
                    'icon' => 'calendar',
                ],
                [
                    'value' => 'evenings',
                    'label' => 'Wieczorne sesje 🌙',
                    'description' => 'Uczę się po pracy/szkole',
                    'icon' => 'moon',
                ],
            ],
        ],
        [
            'id' => 'tone',
            'title' => 'Jaki styl komunikacji preferujesz?',
            'subtitle' => 'Tak będziemy pisać do Ciebie',
            'options' => [
                [
                    'value' => 'formal',
                    'label' => 'Konkretny / Akademicki 🎓',
                    'description' => 'Precyzyjny, fachowy język',
                    'icon' => 'book-open',
                ],
                [
                    'value' => 'casual',
                    'label' => 'Luźny kumpel 🤙',
                    'description' => 'Naturalny, przyjazny ton',
                    'icon' => 'smile',
                ],
                [
                    'value' => 'storytelling',
                    'label' => 'Storytelling 📖',
                    'description' => 'Nauka przez opowieści i przykłady',
                    'icon' => 'book',
                ],
            ],
        ],
        [
            'id' => 'attitude',
            'title' => 'Jaki jest Twój stosunek do nauki?',
            'subtitle' => 'Pomożemy Ci w najlepszy sposób',
            'options' => [
                [
                    'value' => 'stress',
                    'label' => 'Stres i presja 😰',
                    'description' => 'Nauka to dla mnie wyzwanie',
                    'icon' => 'alert-circle',
                ],
                [
                    'value' => 'curiosity',
                    'label' => 'Ciekawość świata 🌟',
                    'description' => 'Uwielbiam odkrywać nowe rzeczy',
                    'icon' => 'star',
                ],
                [
                    'value' => 'routine',
                    'label' => 'Codzienna rutyna 📋',
                    'description' => 'Nauka to część mojego dnia',
                    'icon' => 'check-square',
                ],
                [
                    'value' => 'motivation',
                    'label' => 'Potrzebuję motywacji 🔥',
                    'description' => 'Czasem ciężko mi się zmobilizować',
                    'icon' => 'fire',
                ],
            ],
        ],
        [
            'id' => 'format',
            'title' => 'Jak lubisz przyswajać wiedzę?',
            'subtitle' => 'Dostosujemy format materiałów',
            'options' => [
                [
                    'value' => 'short',
                    'label' => 'Krótkie notki 📝',
                    'description' => 'Esencja w kilku zdaniach',
                    'icon' => 'file-text',
                ],
                [
                    'value' => 'detailed',
                    'label' => 'Szczegółowe rozwinięcia 📚',
                    'description' => 'Lubię wgłębiać się w tematy',
                    'icon' => 'layers',
                ],
                [
                    'value' => 'bullets',
                    'label' => 'Bullet points 🔹',
                    'description' => 'Przejrzyste punkty, łatwe do skanowania',
                    'icon' => 'list',
                ],
            ],
        ],
    ],

    /**
     * Mapowanie preferencji na style promptów AI
     */
    'prompt_styles' => [
        // Kombinacje: tone + time
        'casual_rush' => 'Jesteś blogerem, pisz krótko, używaj metafor i porównań z życia codziennego. Max 2-3 zdania na punkt.',
        'casual_plenty' => 'Jesteś kumplem od nauki, pisz swobodnie ale wyczerpująco. Używaj przykładów i analogii.',
        'formal_rush' => 'Bądź zwięzły i precyzyjny. Używaj terminologii naukowej, ale skracaj do esencji.',
        'formal_plenty' => 'Bądź precyzyjny i wyczerpujący. Używaj terminologii naukowej z pełnymi wyjaśnieniami.',
        'storytelling_rush' => 'Opowiedz krótką historię lub anegdotę, która wyjaśnia koncept. Max 3-4 zdania.',
        'storytelling_plenty' => 'Twórz angażujące opowieści, używaj przykładów z życia, buduj narrację wokół konceptów.',

        // Domyślny styl
        'default' => 'Jesteś przyjaznym ekspertem. Pisz angażująco, zaczynając od "Słuchaj, najważniejsze jest...". Używaj dynamicznego języka.',
    ],

    /**
     * Modyfikatory bazujące na attitude
     */
    'attitude_modifiers' => [
        'stress' => 'Bądź wspierający i pozytywny. Podkreślaj, że materiał jest przystępny. Używaj zachęcających zwrotów.',
        'curiosity' => 'Dodawaj ciekawostki i "fun facts". Prowokuj do dalszej eksploracji tematu.',
        'routine' => 'Bądź konkretny i przewidywalny. Strukturyzuj informacje jasno.',
        'motivation' => 'Używaj energetycznego języka. Pokazuj praktyczne zastosowania i korzyści z nauki.',
    ],

    /**
     * Modyfikatory formatu
     */
    'format_modifiers' => [
        'short' => 'Ogranicz każdy punkt do 1-2 zdań. Priorytetyzuj najważniejsze informacje.',
        'detailed' => 'Rozwijaj każdy punkt z przykładami i kontekstem. Nie pomijaj ważnych detali.',
        'bullets' => 'Formatuj jako bullet points. Każdy punkt na nowej linii, zaczynaj od "•" lub "-".',
    ],
];
