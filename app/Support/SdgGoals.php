<?php

namespace App\Support;

class SdgGoals
{
    /**
     * Pillar categories grouping the 17 SDGs.
     *
     * @var array<string, string>
     */
    public const PILLARS = [
        'all' => 'All 17 Goals (JU)',
        'people' => 'Social (People)',
        'planet' => 'Environment (Planet)',
        'prosperity' => 'Economic (Prosperity)',
        'peace' => 'Peace & Partnerships',
    ];

    /**
     * Complete catalogue of United Nations Sustainable Development Goals.
     *
     * @var array<int, array{id: int, code: string, number: int, title: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>, pillar: string, lead_dept: string, statement: string, targets: list<array{code: string, title: string, status: string, benchmark: int, accountable: string}>}>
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
            'pillar' => 'people',
            'lead_dept' => 'Dept. of Economics & Micro-Finance Unit',
            'statement' => 'End poverty in all its forms everywhere across university communities and peripheral settlements.',
            'targets' => [
                ['code' => 'Target 1.1', 'title' => 'Eradicate Extreme Poverty & Destitution in Savar Sub-Districts', 'status' => 'Compliance Verified', 'benchmark' => 88, 'accountable' => 'Dept. of Economics'],
                ['code' => 'Target 1.2', 'title' => 'Social Safety Net & University Student Emergency Welfare Grants', 'status' => 'Target Exceeded', 'benchmark' => 94, 'accountable' => 'Student Welfare Cell'],
                ['code' => 'Target 1.4', 'title' => 'Affirmative Economic Inclusivity for Disadvantaged Cohorts', 'status' => 'Active Escalation', 'benchmark' => 86, 'accountable' => 'Faculty of Social Sciences'],
                ['code' => 'Target 1.a', 'title' => 'Resource Mobilization for Peri-Urban Micro-Enterprise Research', 'status' => 'Exemplary Status', 'benchmark' => 96, 'accountable' => 'Institutional Research Cell'],
            ],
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
            'pillar' => 'people',
            'lead_dept' => 'Dept. of Food & Nutrition Science',
            'statement' => 'End hunger, achieve food security, improved nutrition and promote sustainable agro-ecological models.',
            'targets' => [
                ['code' => 'Target 2.1', 'title' => 'Subsidized Campus Nutritional Cafeterias for All Students', 'status' => 'Compliance Verified', 'benchmark' => 90, 'accountable' => 'Provost Committee'],
                ['code' => 'Target 2.2', 'title' => 'End Malnutrition Among Low-Income Campus Support Workers', 'status' => 'Target Exceeded', 'benchmark' => 92, 'accountable' => 'Medical Centre & Nutrition Dept'],
                ['code' => 'Target 2.3', 'title' => 'Hydroponic and Organic Agriculture Field Demonstrations', 'status' => 'Active Escalation', 'benchmark' => 85, 'accountable' => 'Dept. of Botany'],
                ['code' => 'Target 2.4', 'title' => 'Sustainable Food Production Systems and Climate Resilient Seeds', 'status' => 'Exemplary Status', 'benchmark' => 95, 'accountable' => 'Faculty of Biological Sciences'],
            ],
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
            'pillar' => 'people',
            'lead_dept' => 'Dept. of Public Health & Informatics',
            'statement' => 'Ensure healthy lives and promote physical and mental well-being for all campus members and surrounding communities.',
            'targets' => [
                ['code' => 'Target 3.1', 'title' => 'Free Rural Health & Mobile Pathology Camps in Savar Sub-district', 'status' => 'Compliance Verified', 'benchmark' => 93, 'accountable' => 'Dept. of Public Health & Informatics'],
                ['code' => 'Target 3.4', 'title' => 'Mental Health Counseling & Preventive Suicide Hotlines on Campus', 'status' => 'Target Exceeded', 'benchmark' => 96, 'accountable' => 'Mental Health Support Unit'],
                ['code' => 'Target 3.8', 'title' => 'Universal Student Health Insurance and 24/7 Emergency Ambulance Care', 'status' => 'Exemplary Status', 'benchmark' => 98, 'accountable' => 'JU Medical Centre'],
                ['code' => 'Target 3.d', 'title' => 'Early Warning & Risk Reduction for Antimicrobial Resistance (AMR)', 'status' => 'Compliance Verified', 'benchmark' => 89, 'accountable' => 'Dept. of Pharmacy'],
            ],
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
            'pillar' => 'people',
            'lead_dept' => 'Institute of Education & Research (IER)',
            'statement' => 'Ensure inclusive and equitable quality education and promote lifelong learning opportunities for all.',
            'targets' => [
                ['code' => 'Target 4.1', 'title' => 'Primary & Secondary Teacher Outreach & Pedagogical Upgradation', 'status' => 'Compliance Verified', 'benchmark' => 91, 'accountable' => 'Institute of Education & Research (IER)'],
                ['code' => 'Target 4.3', 'title' => 'Affordable Technical & Tertiary Higher Education with Merit Scholarships', 'status' => 'Target Exceeded', 'benchmark' => 95, 'accountable' => 'Dean Committee & Registrar Office'],
                ['code' => 'Target 4.5', 'title' => 'Gender Disparities & Specially-Abled Screen Reader Inclusion', 'status' => 'Active Escalation', 'benchmark' => 84, 'accountable' => 'Student Welfare & Proctorial Body'],
                ['code' => 'Target 4.7', 'title' => 'Sustainable Development & Global Citizenship Mandatory Curricula', 'status' => 'Exemplary Status', 'benchmark' => 100, 'accountable' => 'Dept. of Environmental Sciences'],
            ],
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
            'pillar' => 'people',
            'lead_dept' => 'Dept. of Women & Gender Studies',
            'statement' => 'Achieve gender equality and empower all female researchers, students, and institutional professionals.',
            'targets' => [
                ['code' => 'Target 5.1', 'title' => 'Zero-Tolerance Anti-Harassment Framework & Redress Cell', 'status' => 'Compliance Verified', 'benchmark' => 96, 'accountable' => 'Sexual Harassment Prevention Cell'],
                ['code' => 'Target 5.5', 'title' => 'Female Representation in University Academic Council & Leadership', 'status' => 'Target Exceeded', 'benchmark' => 90, 'accountable' => 'Vice-Chancellor Secretariat'],
                ['code' => 'Target 5.b', 'title' => 'STEM Fellowships & Coding Bootcamps for Female Undergraduates', 'status' => 'Compliance Verified', 'benchmark' => 88, 'accountable' => 'Institute of Information Technology (IIT)'],
                ['code' => 'Target 5.c', 'title' => 'Gender-Disaggregated Institutional Policy Audit & Daycare Centers', 'status' => 'Exemplary Status', 'benchmark' => 94, 'accountable' => 'Registrar Administration'],
            ],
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
            'pillar' => 'planet',
            'lead_dept' => 'Dept. of Geological Sciences & Hydrology Lab',
            'statement' => 'Ensure availability and sustainable management of groundwater aquifers, natural wetlands, and sanitation systems.',
            'targets' => [
                ['code' => 'Target 6.1', 'title' => 'Campus-wide Pure Drinking Water RO Filtration Units in All Dormitories', 'status' => 'Target Exceeded', 'benchmark' => 97, 'accountable' => 'Engineering Office (Water Supply)'],
                ['code' => 'Target 6.3', 'title' => 'Effluent Quality Monitoring & Wastewater Bioremediation in Savar Basin', 'status' => 'Compliance Verified', 'benchmark' => 89, 'accountable' => 'Dept. of Environmental Sciences'],
                ['code' => 'Target 6.6', 'title' => 'Preservation of JU Wetland Lakes and Natural Hydrological Catchments', 'status' => 'Exemplary Status', 'benchmark' => 98, 'accountable' => 'Campus Wetland Management Taskforce'],
                ['code' => 'Target 6.b', 'title' => 'Community Water Quality Testing Clinics for Peri-Urban Villages', 'status' => 'Compliance Verified', 'benchmark' => 87, 'accountable' => 'Dept. of Chemistry'],
            ],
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
            'pillar' => 'prosperity',
            'lead_dept' => 'Dept. of Physics & Renewable Energy Unit',
            'statement' => 'Ensure access to reliable, sustainable, and modern clean solar and bio-energy across campus facilities.',
            'targets' => [
                ['code' => 'Target 7.2', 'title' => 'Rooftop Solar PV Installation Across Academic Buildings & Dorms', 'status' => 'Compliance Verified', 'benchmark' => 86, 'accountable' => 'Chief Engineer Office'],
                ['code' => 'Target 7.3', 'title' => 'Campus Energy Efficiency Audit & Transition to 100% LED Lumination', 'status' => 'Target Exceeded', 'benchmark' => 94, 'accountable' => 'Estate Office'],
                ['code' => 'Target 7.a', 'title' => 'International Research Grants for Perovskite Solar Cell Innovation', 'status' => 'Exemplary Status', 'benchmark' => 91, 'accountable' => 'Dept. of Physics'],
                ['code' => 'Target 7.b', 'title' => 'Smart Micro-Grid Infrastructure and Battery Energy Storage Pilot', 'status' => 'Active Escalation', 'benchmark' => 82, 'accountable' => 'Institute of Information Technology (IIT)'],
            ],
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
            'pillar' => 'prosperity',
            'lead_dept' => 'Institute of Business Administration (IBA-JU)',
            'statement' => 'Promote sustained, inclusive economic growth, entrepreneurship incubator programs, and dignified labor standards.',
            'targets' => [
                ['code' => 'Target 8.2', 'title' => 'University Startup Incubator & Industry-Academia Innovation Grants', 'status' => 'Target Exceeded', 'benchmark' => 92, 'accountable' => 'IBA-JU Innovation Hub'],
                ['code' => 'Target 8.5', 'title' => 'Equal Pay for Equal Work & Minimum Wage Enforcement for Campus Staff', 'status' => 'Compliance Verified', 'benchmark' => 95, 'accountable' => 'Registrar & Finance Committee'],
                ['code' => 'Target 8.6', 'title' => 'Youth Career Placement Drives & Graduate Employability Acceleration', 'status' => 'Exemplary Status', 'benchmark' => 97, 'accountable' => 'JU Career Club & Alumni Office'],
                ['code' => 'Target 8.8', 'title' => 'Occupational Health & Safety (OHS) Compliance Across Laboratories', 'status' => 'Compliance Verified', 'benchmark' => 89, 'accountable' => 'Lab Safety Directorate'],
            ],
        ],
        9 => [
            'id' => 9,
            'code' => 'sdg-9',
            'number' => 9,
            'title' => 'Industry, Innovation and Infrastructure',
            'full_title' => 'SDG 9: Industry, Innovation and Infrastructure',
            'url' => 'https://ju.ion.bd/goals/industry-innovation-and-infrastructure',
            'color' => '#FD6925',
            'icon' => 'bi-cpu-fill',
            'keywords' => ['industry', 'infrastructure', 'innovation', 'technology', 'research', 'internet', 'broadband', 'hardware', 'telecom'],
            'pillar' => 'prosperity',
            'lead_dept' => 'Institute of Information Technology (IIT) & CSE',
            'statement' => 'Build resilient digital infrastructure, promote ethical technological innovations, and bridge the digital divide.',
            'targets' => [
                ['code' => 'Target 9.1', 'title' => 'High-Speed Campus Fiber-Optic Backbone & Wi-Fi 6 Ubiquity', 'status' => 'Exemplary Status', 'benchmark' => 99, 'accountable' => 'Network & ICT Cell'],
                ['code' => 'Target 9.5', 'title' => 'Enhance Scientific Research R&D Spend as % of University Endowment', 'status' => 'Target Exceeded', 'benchmark' => 91, 'accountable' => 'Dean Committee'],
                ['code' => 'Target 9.b', 'title' => 'Patent Licensing & Domestic Technology Commercialization Support', 'status' => 'Active Escalation', 'benchmark' => 83, 'accountable' => 'IP & Patent Facilitation Cell'],
                ['code' => 'Target 9.c', 'title' => 'Open-Access Institutional Digital Repository for All Faculty Theses', 'status' => 'Compliance Verified', 'benchmark' => 94, 'accountable' => 'JU Central Library'],
            ],
        ],
        10 => [
            'id' => 10,
            'code' => 'sdg-10',
            'number' => 10,
            'title' => 'Reduced Inequalities',
            'full_title' => 'SDG 10: Reduced Inequalities',
            'url' => 'https://ju.ion.bd/goals/reduced-inequalities',
            'color' => '#DD1367',
            'icon' => 'bi-bar-chart-steps',
            'keywords' => ['inequality', 'equal', 'inclusion', 'discrimination', 'disability', 'minority', 'marginalized', 'quota', 'indigenous'],
            'pillar' => 'people',
            'lead_dept' => 'Dept. of Sociology & Social Welfare',
            'statement' => 'Reduce socio-economic inequalities by upholding affirmative admission quotas, accessible ramps, and social equity.',
            'targets' => [
                ['code' => 'Target 10.2', 'title' => 'Indigenous & Ethnic Minority Quota Protection & Cultural Preservation', 'status' => 'Exemplary Status', 'benchmark' => 98, 'accountable' => 'Central Admission Committee'],
                ['code' => 'Target 10.3', 'title' => 'Barrier-Free Physical Campus Architecture for Wheelchair Navigation', 'status' => 'Active Escalation', 'benchmark' => 85, 'accountable' => 'Chief Engineer Office'],
                ['code' => 'Target 10.4', 'title' => 'Targeted Financial Stipends for Underprivileged First-Gen Students', 'status' => 'Target Exceeded', 'benchmark' => 95, 'accountable' => 'Student Welfare Cell'],
                ['code' => 'Target 10.7', 'title' => 'Inclusive Anti-Bias Pedagogical Framework in Classrooms', 'status' => 'Compliance Verified', 'benchmark' => 90, 'accountable' => 'Faculty of Social Sciences'],
            ],
        ],
        11 => [
            'id' => 11,
            'code' => 'sdg-11',
            'number' => 11,
            'title' => 'Sustainable Cities and Communities',
            'full_title' => 'SDG 11: Sustainable Cities and Communities',
            'url' => 'https://ju.ion.bd/goals/sustainable-cities-and-communities',
            'color' => '#FD9D24',
            'icon' => 'bi-building-fill-check',
            'keywords' => ['cities', 'urban', 'housing', 'transport', 'planning', 'heritage', 'public space', 'resilient', 'disaster'],
            'pillar' => 'prosperity',
            'lead_dept' => 'Dept. of Urban & Regional Planning (URP)',
            'statement' => 'Foster eco-centric, pedestrian-first campus urbanism and partner with Savar Municipality for sustainable regional transit.',
            'targets' => [
                ['code' => 'Target 11.2', 'title' => 'Pedestrian-Only Green Campus Corridors & Free Student Shuttles', 'status' => 'Target Exceeded', 'benchmark' => 96, 'accountable' => 'Transport Committee'],
                ['code' => 'Target 11.4', 'title' => 'Preservation of JU Architectural Heritage & Historic Memorials', 'status' => 'Compliance Verified', 'benchmark' => 92, 'accountable' => 'Dept. of Archaeology'],
                ['code' => 'Target 11.6', 'title' => 'Decentralized Campus Solid Waste Segregation & Composting Hubs', 'status' => 'Exemplary Status', 'benchmark' => 94, 'accountable' => 'Savar Green Campus Initiative'],
                ['code' => 'Target 11.7', 'title' => 'Universal Access to Safe, Green, and Inclusive Public Botanical Spaces', 'status' => 'Exemplary Status', 'benchmark' => 98, 'accountable' => 'Estate Office & Security'],
            ],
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
            'keywords' => ['consumption', 'production', 'waste', 'recycle', 'recycling', 'circular economy', 'plastic', 'sustainable procurement'],
            'pillar' => 'planet',
            'lead_dept' => 'Waste Audit Cell & Dept. of Chemistry',
            'statement' => 'Enforce single-use plastic eradication, sustainable procurement, and hazardous chemical recycling across university laboratories.',
            'targets' => [
                ['code' => 'Target 12.2', 'title' => 'Complete Elimination of Single-Use Plastics Across Campus Cafes', 'status' => 'Target Exceeded', 'benchmark' => 91, 'accountable' => 'Proctorial Office & Estate'],
                ['code' => 'Target 12.4', 'title' => 'Responsible Storage and Neutralization of Chemical Lab Waste', 'status' => 'Compliance Verified', 'benchmark' => 88, 'accountable' => 'Faculty of Mathematical & Physical Sciences'],
                ['code' => 'Target 12.5', 'title' => 'Paperless E-Governance & E-Office Administrative Transformation', 'status' => 'Exemplary Status', 'benchmark' => 96, 'accountable' => 'Vice-Chancellor Secretariat'],
                ['code' => 'Target 12.8', 'title' => 'Campus Sustainability Awareness Campaigns & Green Dorm Competitions', 'status' => 'Compliance Verified', 'benchmark' => 93, 'accountable' => 'SDG Student Ambassadors'],
            ],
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
            'keywords' => ['climate', 'climate change', 'carbon', 'emissions', 'greenhouse', 'global warming', 'resilience', 'mitigation', 'adaptation'],
            'pillar' => 'planet',
            'lead_dept' => 'Faculty of Environmental Sciences',
            'statement' => 'Take decisive institutional action to combat climate disruption through net-zero campus modeling and deltaic climate research.',
            'targets' => [
                ['code' => 'Target 13.1', 'title' => 'Campus Carbon Sequestration Tracking via 697-Acre Arboreal Canopy', 'status' => 'Exemplary Status', 'benchmark' => 97, 'accountable' => 'Dept. of Botany & Forestry'],
                ['code' => 'Target 13.2', 'title' => 'Jahangirnagar University Climate Neutrality Roadmap 2035', 'status' => 'Compliance Verified', 'benchmark' => 89, 'accountable' => 'JU Sustainability Council'],
                ['code' => 'Target 13.3', 'title' => 'Deltaic Climate Change Adaptation Research & Policy Briefs for GOB', 'status' => 'Target Exceeded', 'benchmark' => 95, 'accountable' => 'Centre for Climate Governance'],
                ['code' => 'Target 13.b', 'title' => 'Youth Climate Literacy and Grassroots Climate Advocate Bootcamps', 'status' => 'Compliance Verified', 'benchmark' => 92, 'accountable' => 'JU Model UN & Nature Club'],
            ],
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
            'keywords' => ['water', 'marine', 'ocean', 'fish', 'aquatic', 'wetlands', 'limnology', 'lake', 'river', 'delta', 'fisheries'],
            'pillar' => 'planet',
            'lead_dept' => 'Dept. of Zoology (Limnology & Aquatic Division)',
            'statement' => 'Conserve and sustainably protect freshwater lakes, indigenous fish stocks, and micro-algae bio-indicators.',
            'targets' => [
                ['code' => 'Target 14.1', 'title' => 'Zero Surface Runoff Pollution into Protected University Waterbodies', 'status' => 'Compliance Verified', 'benchmark' => 93, 'accountable' => 'Estate Office & Engineering'],
                ['code' => 'Target 14.2', 'title' => 'Quarterly Limnological Water Quality & Eutrophication Audits', 'status' => 'Target Exceeded', 'benchmark' => 96, 'accountable' => 'Dept. of Zoology'],
                ['code' => 'Target 14.4', 'title' => 'Conservation of Endangered Native Fish Species in Campus Ponds', 'status' => 'Exemplary Status', 'benchmark' => 94, 'accountable' => 'Fisheries Research Unit'],
                ['code' => 'Target 14.a', 'title' => 'Marine & Deltaic Microplastic Biomagnification Research Papers', 'status' => 'Compliance Verified', 'benchmark' => 90, 'accountable' => 'Dept. of Environmental Sciences'],
            ],
        ],
        15 => [
            'id' => 15,
            'code' => 'sdg-15',
            'number' => 15,
            'title' => 'Life on Land',
            'full_title' => 'SDG 15: Life on Land',
            'url' => 'https://ju.ion.bd/goals/life-on-land',
            'color' => '#56C02B',
            'icon' => 'bi-tree-fill',
            'keywords' => ['land', 'forest', 'biodiversity', 'wildlife', 'migratory birds', 'plants', 'animals', 'ecosystem', 'flora', 'fauna', 'conservation'],
            'pillar' => 'planet',
            'lead_dept' => 'Dept. of Zoology & Dept. of Botany',
            'statement' => 'Protect, restore and promote sustainable stewardship of terrestrial ecosystems and the celebrated migratory bird sanctuary.',
            'targets' => [
                ['code' => 'Target 15.1', 'title' => 'Protection of 22 Designated Migratory Bird Wetland Ponds', 'status' => 'Exemplary Status', 'benchmark' => 100, 'accountable' => 'Wildlife & Bird Sanctuary Protection Cell'],
                ['code' => 'Target 15.5', 'title' => 'Halting Deforestation & Strict Moratorium on Campus Tree Felling', 'status' => 'Target Exceeded', 'benchmark' => 98, 'accountable' => 'Campus Greenery & Tree Committee'],
                ['code' => 'Target 15.8', 'title' => 'Eradication of Invasive Alien Floral Species in Botanical Gardens', 'status' => 'Compliance Verified', 'benchmark' => 88, 'accountable' => 'Botanical Garden Directorate'],
                ['code' => 'Target 15.9', 'title' => 'Campus Biodiversity Register & Annual Wildlife Census Cataloging', 'status' => 'Exemplary Status', 'benchmark' => 97, 'accountable' => 'Dept. of Zoology & Nature Club'],
            ],
        ],
        16 => [
            'id' => 16,
            'code' => 'sdg-16',
            'number' => 16,
            'title' => 'Peace, Justice and Strong Institutions',
            'full_title' => 'SDG 16: Peace, Justice and Strong Institutions',
            'url' => 'https://ju.ion.bd/goals/peace-justice-and-strong-institutions',
            'color' => '#00689D',
            'icon' => 'bi-shield-check',
            'keywords' => ['peace', 'justice', 'institution', 'governance', 'law', 'human rights', 'transparency', 'anti-corruption', 'accountability', 'democracy'],
            'pillar' => 'peace',
            'lead_dept' => 'Dept. of Government and Politics & Dept. of Law',
            'statement' => 'Promote peaceful, inclusive, and transparent democratic campus governance, rule of law, and institutional accountability.',
            'targets' => [
                ['code' => 'Target 16.5', 'title' => 'Whistleblower Protection and Transparent Public Financial Auditing', 'status' => 'Compliance Verified', 'benchmark' => 92, 'accountable' => 'Internal Audit Directorate'],
                ['code' => 'Target 16.6', 'title' => 'Right to Information (RTI) Transparency Helpdesk & E-Disclosures', 'status' => 'Target Exceeded', 'benchmark' => 96, 'accountable' => 'Information & Public Relations Office'],
                ['code' => 'Target 16.7', 'title' => 'Democratic Student Senate Representation & Participatory Budgeting', 'status' => 'Active Escalation', 'benchmark' => 84, 'accountable' => 'Senate Secretariat'],
                ['code' => 'Target 16.10', 'title' => 'Academic Freedom and Fundamental Human Rights Institutional Shield', 'status' => 'Exemplary Status', 'benchmark' => 95, 'accountable' => 'Teachers Association & Syndicate'],
            ],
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
            'pillar' => 'peace',
            'lead_dept' => 'Office of International Relations & Liaison Cell',
            'statement' => 'Strengthen multi-stakeholder partnerships with UN agencies, international universities, and civil society alliances.',
            'targets' => [
                ['code' => 'Target 17.6', 'title' => 'Bilateral Research MoUs with International Universities', 'status' => 'Target Exceeded', 'benchmark' => 94, 'accountable' => 'Office of International Relations'],
                ['code' => 'Target 17.9', 'title' => 'Capacity Building via UN Sustainable Development Solutions Network (SDSN)', 'status' => 'Compliance Verified', 'benchmark' => 91, 'accountable' => 'JU Sustainability Council'],
                ['code' => 'Target 17.16', 'title' => 'Cross-Sectoral Knowledge Exchange with NGOs and Savar Industry Leaders', 'status' => 'Exemplary Status', 'benchmark' => 96, 'accountable' => 'Office of Research Impact'],
                ['code' => 'Target 17.18', 'title' => 'High-Quality Open Disaggregated SDG Progress Telemetry Data Portal', 'status' => 'Exemplary Status', 'benchmark' => 99, 'accountable' => 'SDG Portal Engineering Team'],
            ],
        ],
    ];

    /**
     * Get all SDG goals.
     *
     * @return array<int, array{id: int, code: string, number: int, title: string, name: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>, pillar: string, lead_dept: string, statement: string, targets: list<array{code: string, title: string, status: string, benchmark: int, accountable: string}>}>
     */
    public static function all(): array
    {
        $goals = [];
        foreach (self::GOALS as $id => $goal) {
            $goals[$id] = self::formatGoal($goal);
        }

        return $goals;
    }

    /**
     * Find a specific SDG by ID or Number.
     *
     * @return array{id: int, code: string, number: int, title: string, name: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>, pillar: string, lead_dept: string, statement: string, targets: list<array{code: string, title: string, status: string, benchmark: int, accountable: string}>}|null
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

        return self::formatGoal(self::GOALS[$id]);
    }

    /**
     * Ensure consistent keys across all goal records.
     *
     * @param  array<string, mixed>  $goal
     * @return array{id: int, code: string, number: int, title: string, name: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>, pillar: string, lead_dept: string, statement: string, targets: list<array{code: string, title: string, status: string, benchmark: int, accountable: string}>}
     */
    protected static function formatGoal(array $goal): array
    {
        $goal['name'] = $goal['title'];
        $goal['pillar'] = $goal['pillar'] ?? 'people';
        $goal['lead_dept'] = $goal['lead_dept'] ?? 'SDG Sustainability Council';
        $goal['statement'] = $goal['statement'] ?? 'Advancing sustainable development through education, research, and campus community engagement.';
        $goal['targets'] = $goal['targets'] ?? [
            ['code' => "Target {$goal['id']}.1", 'title' => 'Institutional Alignment & Implementation', 'status' => 'Compliance Verified', 'benchmark' => 90, 'accountable' => 'Academic Council'],
            ['code' => "Target {$goal['id']}.2", 'title' => 'Community Outreach & Regional Empowerment', 'status' => 'Target Exceeded', 'benchmark' => 95, 'accountable' => 'Office of Student Affairs'],
            ['code' => "Target {$goal['id']}.3", 'title' => 'Scholarly Research & Publication Output', 'status' => 'Compliance Verified', 'benchmark' => 88, 'accountable' => 'Institutional Research Cell'],
            ['code' => "Target {$goal['id']}.4", 'title' => 'Monitoring, Evaluation & Transparent Reporting', 'status' => 'Exemplary Status', 'benchmark' => 96, 'accountable' => 'Quality Assurance Cell (IQAC)'],
        ];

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
