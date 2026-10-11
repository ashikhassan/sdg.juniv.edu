<?php

namespace App\Support;

class SdgGoals
{
    /**
     * Complete catalogue of United Nations Sustainable Development Goals.
     *
     * @var array<int, array{id: int, code: string, number: int, title: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>}>
     */
    public const GOALS = [
        1 => [
            'id' => 1,
            'code' => 'sdg-1',
            'number' => 1,
            'title' => 'No Poverty',
            'full_title' => 'SDG 1: No Poverty',
            'url' => 'https://ju.ion.bd/goals/no-poverty',
            'color' => '#E5243B',
            'icon' => 'bi-cash-coin',
            'keywords' => ['poverty', 'poor', 'destitute', 'income', 'vulnerable', 'microfinance', 'welfare', 'livelihood'],
        ],
        2 => [
            'id' => 2,
            'code' => 'sdg-2',
            'number' => 2,
            'title' => 'Zero Hunger',
            'full_title' => 'SDG 2: Zero Hunger',
            'url' => 'https://ju.ion.bd/goals/zero-hunger',
            'color' => '#DDA63A',
            'icon' => 'bi-egg-fried',
            'keywords' => ['hunger', 'food', 'nutrition', 'agriculture', 'farming', 'crops', 'malnutrition', 'food security'],
        ],
        3 => [
            'id' => 3,
            'code' => 'sdg-3',
            'number' => 3,
            'title' => 'Good Health and Well-being',
            'full_title' => 'SDG 3: Good Health and Well-being',
            'url' => 'https://ju.ion.bd/goals/good-health-and-well-being',
            'color' => '#4C9F38',
            'icon' => 'bi-heart-pulse-fill',
            'keywords' => ['health', 'well-being', 'wellbeing', 'medicine', 'hospital', 'disease', 'mental health', 'vaccine', 'healthcare', 'clinic'],
        ],
        4 => [
            'id' => 4,
            'code' => 'sdg-4',
            'number' => 4,
            'title' => 'Quality Education',
            'full_title' => 'SDG 4: Quality Education',
            'url' => 'https://ju.ion.bd/goals/quality-education',
            'color' => '#C5192D',
            'icon' => 'bi-mortarboard-fill',
            'keywords' => ['education', 'learning', 'school', 'university', 'student', 'teaching', 'literacy', 'training', 'scholarship', 'academic'],
        ],
        5 => [
            'id' => 5,
            'code' => 'sdg-5',
            'number' => 5,
            'title' => 'Gender Equality',
            'full_title' => 'SDG 5: Gender Equality',
            'url' => 'https://ju.ion.bd/goals/gender-equality',
            'color' => '#FF3A21',
            'icon' => 'bi-gender-ambiguous',
            'keywords' => ['gender', 'women', 'female', 'girls', 'empowerment', 'equality', 'maternal', 'feminism'],
        ],
        6 => [
            'id' => 6,
            'code' => 'sdg-6',
            'number' => 6,
            'title' => 'Clean Water and Sanitation',
            'full_title' => 'SDG 6: Clean Water and Sanitation',
            'url' => 'https://ju.ion.bd/goals/clean-water-and-sanitation',
            'color' => '#26BDE2',
            'icon' => 'bi-droplet-fill',
            'keywords' => ['water', 'sanitation', 'clean water', 'hygiene', 'drinking water', 'wastewater', 'sewage', 'aquifer', 'rainwater'],
        ],
        7 => [
            'id' => 7,
            'code' => 'sdg-7',
            'number' => 7,
            'title' => 'Affordable and Clean Energy',
            'full_title' => 'SDG 7: Affordable and Clean Energy',
            'url' => 'https://ju.ion.bd/goals/affordable-and-clean-energy',
            'color' => '#FCC30B',
            'icon' => 'bi-lightning-charge-fill',
            'keywords' => ['energy', 'renewable', 'solar', 'wind', 'electricity', 'clean energy', 'biofuel', 'grid', 'power'],
        ],
        8 => [
            'id' => 8,
            'code' => 'sdg-8',
            'number' => 8,
            'title' => 'Decent Work and Economic Growth',
            'full_title' => 'SDG 8: Decent Work and Economic Growth',
            'url' => 'https://ju.ion.bd/goals/decent-work-and-economic-growth',
            'color' => '#A21942',
            'icon' => 'bi-graph-up-arrow',
            'keywords' => ['work', 'job', 'employment', 'economy', 'economic', 'gdp', 'labor', 'business', 'enterprise', 'entrepreneurship'],
        ],
        9 => [
            'id' => 9,
            'code' => 'sdg-9',
            'number' => 9,
            'title' => 'Industry, Innovation and Infrastructure',
            'full_title' => 'SDG 9: Industry, Innovation and Infrastructure',
            'url' => 'https://ju.ion.bd/goals/industry-innovation-and-infrastructure',
            'color' => '#FD6925',
            'icon' => 'bi-gear-wide-connected',
            'keywords' => ['industry', 'innovation', 'infrastructure', 'technology', 'engineering', 'manufacturing', 'research and development', 'r&d', 'broadband', 'ai'],
        ],
        10 => [
            'id' => 10,
            'code' => 'sdg-10',
            'number' => 10,
            'title' => 'Reducing Inequality',
            'full_title' => 'SDG 10: Reducing Inequality',
            'url' => 'https://ju.ion.bd/goals/reduced-inequalities',
            'color' => '#DD1367',
            'icon' => 'bi-arrows-angle-contract',
            'keywords' => ['inequality', 'inclusion', 'discrimination', 'disability', 'diversity', 'minority', 'marginalized', 'human rights'],
        ],
        11 => [
            'id' => 11,
            'code' => 'sdg-11',
            'number' => 11,
            'title' => 'Sustainable Cities and Communities',
            'full_title' => 'SDG 11: Sustainable Cities and Communities',
            'url' => 'https://ju.ion.bd/goals/sustainable-cities-and-communities',
            'color' => '#FD9D24',
            'icon' => 'bi-buildings-fill',
            'keywords' => ['city', 'cities', 'urban', 'community', 'communities', 'housing', 'transport', 'settlement', 'smart city', 'disaster risk'],
        ],
        12 => [
            'id' => 12,
            'code' => 'sdg-12',
            'number' => 12,
            'title' => 'Responsible Consumption and Production',
            'full_title' => 'SDG 12: Responsible Consumption and Production',
            'url' => 'https://ju.ion.bd/goals/responsible-consumption-and-production',
            'color' => '#BF8B2E',
            'icon' => 'bi-recycle',
            'keywords' => ['consumption', 'production', 'waste', 'recycling', 'recycle', 'circular economy', 'plastic', 'sustainable procurement'],
        ],
        13 => [
            'id' => 13,
            'code' => 'sdg-13',
            'number' => 13,
            'title' => 'Climate Action',
            'full_title' => 'SDG 13: Climate Action',
            'url' => 'https://ju.ion.bd/goals/climate-action',
            'color' => '#3F7E44',
            'icon' => 'bi-cloud-sun-fill',
            'keywords' => ['climate', 'global warming', 'emission', 'carbon', 'greenhouse', 'adaptation', 'mitigation', 'weather', 'flood', 'drought'],
        ],
        14 => [
            'id' => 14,
            'code' => 'sdg-14',
            'number' => 14,
            'title' => 'Life Below Water',
            'full_title' => 'SDG 14: Life Below Water',
            'url' => 'https://ju.ion.bd/goals/life-below-water',
            'color' => '#0A97D9',
            'icon' => 'bi-water',
            'keywords' => ['ocean', 'marine', 'sea', 'fish', 'fisheries', 'aquatic', 'coral', 'coastal', 'underwater', 'life below water'],
        ],
        15 => [
            'id' => 15,
            'code' => 'sdg-15',
            'number' => 15,
            'title' => 'Life On Land',
            'full_title' => 'SDG 15: Life On Land',
            'url' => 'https://ju.ion.bd/goals/life-on-land',
            'color' => '#56C02B',
            'icon' => 'bi-tree-fill',
            'keywords' => ['land', 'forest', 'biodiversity', 'wildlife', 'ecosystem', 'soil', 'deforestation', 'animals', 'flora', 'fauna', 'conservation'],
        ],
        16 => [
            'id' => 16,
            'code' => 'sdg-16',
            'number' => 16,
            'title' => 'Peace, Justice, and Strong Institutions',
            'full_title' => 'SDG 16: Peace, Justice, and Strong Institutions',
            'url' => 'https://ju.ion.bd/goals/peace-justice-and-strong-institutions',
            'color' => '#00689D',
            'icon' => 'bi-shield-check',
            'keywords' => ['peace', 'justice', 'institution', 'institutions', 'rule of law', 'governance', 'anti-corruption', 'transparency', 'human rights', 'policy'],
        ],
        17 => [
            'id' => 17,
            'code' => 'sdg-17',
            'number' => 17,
            'title' => 'Partnerships for the Goals',
            'full_title' => 'SDG 17: Partnerships for the Goals',
            'url' => 'https://ju.ion.bd/goals/partnerships-for-the-goals',
            'color' => '#19486A',
            'icon' => 'bi-diagram-3-fill',
            'keywords' => ['partnership', 'partnerships', 'collaboration', 'cooperation', 'multistakeholder', 'global partnership', 'alliance', 'network', 'consortium'],
        ],
    ];

    /**
     * Get all SDG goals.
     *
     * @return array<int, array{id: int, code: string, number: int, title: string, name: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>}>
     */
    public static function all(): array
    {
        $goals = [];
        foreach (self::GOALS as $id => $goal) {
            $goal['name'] = $goal['title'];
            $goals[$id] = $goal;
        }

        return $goals;
    }

    /**
     * Find a specific SDG by ID or Number.
     *
     * @return array{id: int, code: string, number: int, title: string, name: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>}|null
     */
    public static function find(int|string|null $id): ?array
    {
        if ($id === null) {
            return null;
        }

        $id = (int) $id;
        if (! isset(self::GOALS[$id])) {
            return null;
        }

        $goal = self::GOALS[$id];
        $goal['name'] = $goal['title'];

        return $goal;
    }

    /**
     * Get details for multiple SDG IDs.
     *
     * @param  array<int|string>|null  $ids
     * @return list<array{id: int, code: string, number: int, title: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>}>
     */
    public static function findMany(?array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $results = [];
        foreach ($ids as $id) {
            $goal = self::find($id);
            if ($goal) {
                $results[] = $goal;
            }
        }

        return $results;
    }

    /**
     * Heuristic keyword analysis to suggest matching SDGs from text.
     *
     * @return array<int, string> Map of SDG ID => matched reason
     */
    public static function suggestByKeywords(string $text): array
    {
        $normalizedText = strtolower($text);
        $matched = [];

        foreach (self::GOALS as $id => $goal) {
            $matchedKeywords = [];
            foreach ($goal['keywords'] as $keyword) {
                if (str_contains($normalizedText, strtolower($keyword))) {
                    $matchedKeywords[] = $keyword;
                }
            }

            if (! empty($matchedKeywords)) {
                $matched[$id] = "Relevant to {$goal['title']} (matches: ".implode(', ', array_slice($matchedKeywords, 0, 3)).')';
            }
        }

        // Return top 5 matches
        return array_slice($matched, 0, 5, true);
    }
}
