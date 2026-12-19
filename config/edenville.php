<?php

return [
    'company' => [
        'name' => env('SITE_NAME', 'Edenville Constructions Limited'),
        'legal_name' => 'Edenville Constructions Limited',
        'address_line1' => 'Wood Vale Grove, Westlands, Nairobi, Kenya',
        'address_line2' => 'P.O. Box 51609-00100 · Reg. No. PVT-DLULX8PZ',
        'phone' => '+254 701 436029',
        'email' => env('NN_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS', 'info@edenvilleconstructions.co.ke')),
        'registration_no' => 'PVT-DLULX8PZ',
    ],

    'services' => [
        'building-construction' => [
            'title' => 'Building Construction',
            'category' => 'Core Construction',
            'summary' => 'End-to-end commercial, residential, institutional, and industrial building execution across Kenya.',
            'deliverables' => ['Substructure & reinforced concrete frames', 'Masonry, roofing & weatherproofing', 'Full QA/QC inspection & handover packs'],
        ],
        'civil-engineering' => [
            'title' => 'Civil Engineering',
            'category' => 'Core Construction',
            'summary' => 'Earthworks, stormwater drainage, paved estates, retaining structures, and bulk municipal utilities.',
            'deliverables' => ['Site grading & geotechnical earthworks', 'Box culverts, sewers & paved driveways', 'Borehole civil pads & water retaining tanks'],
        ],
        'structural-engineering' => [
            'title' => 'Structural Engineering',
            'category' => 'Engineering & Design',
            'summary' => 'Preliminary structural framing, reinforced concrete detailing, steelwork fabrication checks, and site supervision.',
            'deliverables' => ['Gravity & lateral load assessments', 'Bar bending schedules & steel connections', 'Structural integrity audits & retrofit design'],
        ],
        'design-build' => [
            'title' => 'Design & Build',
            'category' => 'Engineering & Design',
            'summary' => 'Integrated architectural coordination, engineering design, BOQ budgeting, and single-point site delivery.',
            'deliverables' => ['Single contract accountability', 'Iterative value engineering pre-tender', 'Fast-tracked design-to-construction schedules'],
        ],
        'project-management' => [
            'title' => 'Project Management',
            'category' => 'Delivery & Controls',
            'summary' => 'CPM master scheduling, contractor coordination, cost controls, RFI/NCR logs, and client valuation reviews.',
            'deliverables' => ['Critical path schedule tracking', 'Monthly interim payment valuation checks', 'Snagging, commissioning & close-out'],
        ],
        'mechanical-works' => [
            'title' => 'Mechanical Works',
            'category' => 'MEP & Specialist',
            'summary' => 'Plumbing, fire suppression hydraulics, HVAC ventilation, solar water heating, and lift shaft coordination.',
            'deliverables' => ['Pressurized PPR/HDPE reticulation', 'Fire hose reels & sprinkler risers', 'Commercial chiller & exhaust ductwork'],
        ],
        'electrical-works' => [
            'title' => 'Electrical Works',
            'category' => 'MEP & Specialist',
            'summary' => 'HV/LV distribution boards, solar hybrid backup inverters, earthing protection, and structured lighting.',
            'deliverables' => ['EPRA-compliant LV distribution switchgear', 'Solar PV & diesel generator synchronization', 'Lightning protection & surge arrestors'],
        ],
        'interior-design' => [
            'title' => 'Interior Design',
            'category' => 'Finishes & Living',
            'summary' => 'Commercial office fit-outs, custom cabinetry, acoustic partitioning, stone tiling, and lighting specification.',
            'deliverables' => ['Spatial flow & bespoke joinery shop drawings', 'Acoustic ceiling & glass partition installation', 'Turnkey residential & corporate fit-outs'],
        ],
        'landscaping' => [
            'title' => 'Landscaping Services',
            'category' => 'Finishes & Living',
            'summary' => 'Hardscape cabro courts, indigenous drought-tolerant planting, automated drip irrigation, and outdoor lighting.',
            'deliverables' => ['Permeable walkways & perimeter walls', 'Rainwater harvesting swales & lawns', 'Drip irrigation & courtyard furniture'],
        ],
        'property-development' => [
            'title' => 'Property Development',
            'category' => 'Delivery & Controls',
            'summary' => 'Feasibility appraisals, development phasing, county statutory approvals, and asset handover readiness.',
            'deliverables' => ['Highest-and-best-use yield feasibility', 'NCA, NEMA & county plan submission pack', 'Phased capital drawdown monitoring'],
        ],
        'smart-house-technology' => [
            'title' => 'Smart House Technology',
            'category' => 'MEP & Specialist',
            'summary' => 'Fiber backbone cabling, smart metering, IP CCTV security, access control, and energy-efficient automation.',
            'deliverables' => ['Cat6A/Fiber structured cabling infrastructure', 'KNX/Zigbee climate & lighting automation', 'Integrated CCTV, intercom & smart locks'],
        ],
        'quantity-surveying' => [
            'title' => 'Quantity Surveying & BOQs',
            'category' => 'Engineering & Design',
            'summary' => 'Digital drawing take-offs, reconciled bills of quantities, tender comparisons, and contract cost verification.',
            'deliverables' => ['Standard-method-of-measurement BOQs', 'Material rate provenance & variation audits', 'Take-off-to-BOQ reconciliation schedules'],
        ],
    ],

    'projects_showcase' => [
        [
            'code' => 'EDV-CASE-01',
            'title' => 'Westlands Commercial Tower Fit-Out',
            'sector' => 'Commercial Office',
            'location' => 'Westlands, Nairobi',
            'scope' => 'Six-floor MEP upgrade, acoustic glass partitioning, LV switchgear, and smart lighting automation.',
        ],
        [
            'code' => 'EDV-CASE-02',
            'title' => 'Karen Contemporary Family Residence',
            'sector' => 'Residential Design & Build',
            'location' => 'Karen, Nairobi',
            'scope' => 'Reinforced concrete frame, cantilevered steel terrace, stone cladding, and solar water reticulation.',
        ],
        [
            'code' => 'EDV-CASE-03',
            'title' => 'Athi River Industrial Logistics Yard',
            'sector' => 'Civil & Structural',
            'location' => 'Mavoko, Machakos County',
            'scope' => 'Portal frame steel warehouse, heavy-duty reinforced concrete slab, stormwater drainage, and cabro apron.',
        ],
        [
            'code' => 'EDV-CASE-04',
            'title' => 'Upper Hill Structural & MEP Upgrade',
            'sector' => 'Institutional Retrofit',
            'location' => 'Upper Hill, Nairobi',
            'scope' => 'Structural steel strengthening, fire riser installation, and tenant-ready utility commissioning.',
        ],
    ],

    'library_documents' => [
        [
            'slug' => 'pre-construction-document-checklist',
            'file' => 'pre-construction-document-checklist.pdf',
            'title' => 'Pre-Construction Document Checklist',
            'code' => 'EDV-LIB-001',
            'description' => 'Essential architectural, structural, NEMA, NCA, and utility approvals needed before breaking ground in Kenya.',
        ],
        [
            'slug' => 'boq-preparation-checklist',
            'file' => 'boq-preparation-checklist.pdf',
            'title' => 'BOQ Preparation & Tender Readiness Checklist',
            'code' => 'EDV-LIB-002',
            'description' => 'Step-by-step verification guide for drawing completeness, specification clarity, and provisional sum discipline.',
        ],
        [
            'slug' => 'construction-project-preparation-checklist',
            'file' => 'construction-project-preparation-checklist.pdf',
            'title' => 'Construction Project Mobilization Checklist',
            'code' => 'EDV-LIB-003',
            'description' => 'Site hoarding, soil testing verification, safety induction, and baseline scheduling steps for project owners.',
        ],
    ],

    'shop_catalog' => [
        [
            'id' => 'pkg-standard',
            'group' => 'House Packages',
            'name' => 'Standard House Package',
            'price_label' => 'Quote on request',
            'summary' => 'Ceramic tile floors, IT5 box-profile roof, standard cabinetry, and dependable residential finishes.',
        ],
        [
            'id' => 'pkg-executive',
            'group' => 'House Packages',
            'name' => 'Executive Turnkey Residence',
            'price_label' => 'Quote on request',
            'summary' => 'Porcelain large-format finishes, solar water heating, smart access pre-wiring, and landscaped courtyard.',
        ],
        [
            'id' => 'mat-rebar-y12',
            'group' => 'Structural & Framing',
            'name' => 'High-Yield Deformed Steel Rebar (D12/D16)',
            'price_label' => 'Market rate · KEBS certified',
            'summary' => 'Mill-certified BS 4449 deformed reinforcement bars for foundations, columns, and suspended slabs.',
        ],
        [
            'id' => 'mat-ready-mix-c25',
            'group' => 'Structural & Framing',
            'name' => 'Grade C25/30 Ready-Mix Structural Concrete',
            'price_label' => 'Per cubic meter · Nairobi Metro',
            'summary' => 'Batch-tested structural concrete delivered by transit mixer with slump & 28-day cube test records.',
        ],
        [
            'id' => 'mat-cabro-60mm',
            'group' => 'Civil & External Works',
            'name' => 'Heavy-Duty Interlocking Cabro Pavers (60mm)',
            'price_label' => 'Per sq. meter · Supply or Supply & Fix',
            'summary' => 'High-compressive-strength vibro-compacted concrete pavers for driveways and commercial courtyards.',
        ],
        [
            'id' => 'mat-solar-hybrid-5kw',
            'group' => 'MEP & Smart Systems',
            'name' => '5kVA Solar Hybrid Inverter & Lithium Kit',
            'price_label' => 'Quote with site load survey',
            'summary' => 'Tier-1 solar MPPT hybrid inverter paired with LiFePO4 storage and surge-protected changeover panel.',
        ],
    ],
];
