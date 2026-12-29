<div class="cbm-page-container">
    <style>
        .ach-mod-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.28rem;
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 700;
            white-space: nowrap;
            line-height: 1.3;
        }
        .ach-mod-FINDING      { background: rgba(244, 63, 94, 0.13); color: #e11d48; border: 1px solid rgba(244, 63, 94, 0.28); }
        .ach-mod-ICT          { background: rgba(236, 72, 153, 0.13); color: #db2777; border: 1px solid rgba(236, 72, 153, 0.28); }
        .ach-mod-CML          { background: rgba(53, 91, 245, 0.14); color: var(--cbm-blue, #355BF5); border: 1px solid rgba(53, 91, 245, 0.28); }
        .ach-mod-WO           { background: var(--cbm-lavender-surface, #E1E3FA); color: var(--cbm-lavender-text, #2E2D4D); border: 1px solid var(--cbm-lavender-border, #CED1F7); }
        .ach-mod-DMI          { background: rgba(245, 158, 11, 0.14); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.28); }
        .ach-mod-NSRDI        { background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25); }
        .ach-mod-DBI          { background: rgba(16, 185, 129, 0.13); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.28); }
        .ach-mod-PPO          { background: rgba(139, 92, 246, 0.14); color: #7c3aed; border: 1px solid rgba(139, 92, 246, 0.28); }
        .ach-mod-CLEANING     { background: rgba(14, 165, 233, 0.13); color: #0284c7; border: 1px solid rgba(14, 165, 233, 0.28); }
        .ach-mod-TRANSIT      { background: rgba(20, 184, 166, 0.13); color: #0d9488; border: 1px solid rgba(20, 184, 166, 0.28); }
        .ach-mod-SURVEILLANCE { background: rgba(210, 252, 89, 0.22); color: #17161B; border: 1px solid rgba(163, 217, 29, 0.45); }
        :root:not(.cbm-light) .ach-mod-FINDING      { color: #fb7185; }
        :root:not(.cbm-light) .ach-mod-ICT          { color: #f472b6; }
        :root:not(.cbm-light) .ach-mod-DMI          { color: #fbbf24; }
        :root:not(.cbm-light) .ach-mod-NSRDI        { color: #f87171; }
        :root:not(.cbm-light) .ach-mod-PPO          { color: #c4b5fd; }
        :root:not(.cbm-light) .ach-mod-CLEANING     { color: #38bdf8; }
        :root:not(.cbm-light) .ach-mod-TRANSIT      { color: #2dd4bf; }
        :root:not(.cbm-light) .ach-mod-SURVEILLANCE {
            background: rgba(210, 252, 89, 0.16);
            color: #D2FC59;
            border-color: rgba(210, 252, 89, 0.35);
        }

        .ach-sta-chip {
            display: inline-flex;
            align-items: center;
            padding: 0.16rem 0.52rem;
            border-radius: 0.45rem;
            font-size: 0.69rem;
            font-weight: 800;
            background: var(--cbm-bg-subtle);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-card-border);
            letter-spacing: 0.03em;
        }

        .ach-sta-filter-chip {
            cursor: pointer;
            transition: all .16s ease;
        }
        .ach-sta-filter-chip:hover {
            border-color: var(--cbm-blue);
            transform: translateY(-1px);
        }
        .ach-sta-filter-chip.is-active {
            background: var(--cbm-blue);
            color: #FFFFFF;
            border-color: var(--cbm-blue);
            box-shadow: 0 2px 8px rgba(53, 91, 245, 0.35);
        }

        .ach-fleet-row {
            cursor: pointer;
            transition: background-color .14s ease;
        }
        .ach-fleet-row:hover {
            background: var(--cbm-nav-hover);
        }

        .ach-detail-row {
            transition: background-color .14s ease;
        }
        .ach-detail-row:hover {
            background: var(--cbm-nav-hover) !important;
        }

        .ach-inspect-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.38rem 0.45rem 0.38rem 0.9rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            background: #17161B;
            color: #FFFFFF;
            border: 1px solid #17161B;
            cursor: pointer;
            transition: transform .18s cubic-bezier(.16, 1, .3, 1), box-shadow .18s ease, background .18s ease;
        }
        :root:not(.cbm-light) .ach-inspect-btn {
            background: #D2FC59;
            color: #17161B;
            border-color: #D2FC59;
        }
        .ach-inspect-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px -4px rgba(23, 22, 27, 0.26);
        }
        .ach-inspect-btn:hover .ach-inspect-arrow {
            transform: translateX(2px);
        }
        .ach-inspect-arrow {
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 999px;
            background: #D2FC59;
            color: #17161B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform .18s cubic-bezier(.16, 1, .3, 1);
        }
        :root:not(.cbm-light) .ach-inspect-arrow {
            background: #17161B;
            color: #D2FC59;
        }

        .ach-inspect-mini-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.24rem 0.58rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            background: var(--cbm-bg-subtle);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-card-border);
            cursor: pointer;
            transition: all .16s ease;
            white-space: nowrap;
        }
        .ach-inspect-mini-btn:hover {
            background: #17161B;
            color: #FFFFFF;
            border-color: #17161B;
        }
        :root:not(.cbm-light) .ach-inspect-mini-btn:hover {
            background: #FFFFFF;
            color: #17161B;
            border-color: #FFFFFF;
        }

        .ach-photo-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.28rem;
            padding: 0.14rem 0.48rem;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 700;
            background: rgba(53, 91, 245, 0.12);
            color: var(--cbm-blue, #355BF5);
            border: 1px solid rgba(53, 91, 245, 0.28);
            cursor: pointer;
            transition: background-color .15s ease, transform .15s ease;
            white-space: nowrap;
        }
        .ach-photo-chip:hover {
            background: rgba(53, 91, 245, 0.22);
            transform: translateY(-1px);
        }

        .ach-photo-thumb {
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .ach-photo-thumb:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0,0,0,0.22);
        }

        /* Interactive 3 Summary Cards in Detail View */
        .ach-kpi-card {
            position: relative;
            padding: 1.2rem 1.3rem;
            border-radius: 1.15rem;
            cursor: pointer;
            text-align: left;
            width: 100%;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg);
            transition: transform .2s cubic-bezier(.16, 1, .3, 1), border-color .18s ease, box-shadow .2s ease;
        }
        .ach-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px -8px rgba(15, 23, 42, .12);
        }
        :root:not(.cbm-light) .ach-kpi-card:hover {
            box-shadow: 0 14px 32px -8px rgba(0, 0, 0, .35);
        }
        .ach-kpi-card.is-active-open {
            border-color: rgba(245, 158, 11, 0.6);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.14);
        }
        .ach-kpi-card.is-active-closed {
            border-color: rgba(16, 185, 129, 0.55);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.13);
        }
        .ach-kpi-card.is-active-all {
            border-color: rgba(53, 91, 245, 0.55);
            box-shadow: 0 0 0 3px rgba(53, 91, 245, 0.13);
        }

        .ach-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.22rem 0.65rem;
            border-radius: 999px;
            font-size: 0.69rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }
        .ach-status-open {
            background: rgba(245, 158, 11, 0.15);
            color: #b45309;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        :root:not(.cbm-light) .ach-status-open {
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border-color: rgba(245, 158, 11, 0.35);
        }
        .ach-status-hold {
            background: rgba(239, 68, 68, 0.14);
            color: #b91c1c;
            border: 1px solid rgba(239, 68, 68, 0.32);
        }
        :root:not(.cbm-light) .ach-status-hold {
            background: rgba(239, 68, 68, 0.18);
            color: #f87171;
            border-color: rgba(239, 68, 68, 0.35);
        }
        .ach-status-closed {
            background: rgba(16, 185, 129, 0.13);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        :root:not(.cbm-light) .ach-status-closed {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border-color: rgba(16, 185, 129, 0.32);
        }
        .ach-dot-live {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
            display: inline-block;
        }
        .ach-row-open td:first-child {
            box-shadow: inset 3px 0 0 #f59e0b;
        }
        .ach-person-list {
            display: flex;
            flex-direction: column;
            gap: 0.28rem;
        }
        .ach-person-row {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            flex-wrap: wrap;
            line-height: 1.3;
        }
        .ach-person-name {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--cbm-text);
        }
        .ach-person-nik {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.08rem 0.42rem;
            border-radius: 0.38rem;
            background: var(--cbm-bg-subtle);
            color: var(--cbm-text-muted);
            border: 1px solid var(--cbm-card-border);
            letter-spacing: 0.02em;
        }

        /* Fitur 4: Station Trajectory Styles */
        .ach-trajectory-track {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            overflow-x: auto;
            padding: 0.4rem 0.2rem;
            scrollbar-width: thin;
        }
        .ach-trajectory-node {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            padding: 0.55rem 0.85rem;
            border-radius: 0.75rem;
            background: var(--cbm-bg-subtle);
            border: 1px solid var(--cbm-card-border);
            cursor: pointer;
            text-align: left;
            min-width: 140px;
            flex-shrink: 0;
            transition: all .16s ease;
        }
        .ach-trajectory-node:hover {
            transform: translateY(-2px);
            border-color: var(--cbm-blue);
        }
        .ach-trajectory-node.is-active {
            border-color: var(--cbm-blue);
            background: rgba(53, 91, 245, 0.08);
            box-shadow: 0 0 0 2px rgba(53, 91, 245, 0.25);
        }
        .ach-trajectory-node.has-open {
            border-color: var(--cbm-card-border);
        }
        .ach-traj-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
        }
        .ach-traj-code {
            font-size: 0.82rem;
            font-weight: 900;
            letter-spacing: 0.04em;
            color: var(--cbm-text);
        }
        .ach-traj-date {
            font-size: 0.68rem;
            color: var(--cbm-text-muted);
        }
        .ach-traj-status {
            font-size: 0.69rem;
            font-weight: 700;
        }
        .ach-traj-status.is-open {
            color: #d97706;
        }
        :root:not(.cbm-light) .ach-traj-status.is-open {
            color: #fbbf24;
        }
        .ach-traj-status.is-closed {
            color: #10b981;
        }
        .ach-traj-tech {
            font-size: 0.65rem;
            color: var(--cbm-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ach-traj-connector {
            color: var(--cbm-text-muted);
            opacity: 0.4;
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }

        /* Fitur 2: Cabin Blueprint Styles */
        .ach-blueprint-card {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 1.25rem;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            overflow: hidden;
        }
        .ach-blueprint-zones {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
            margin-top: 0.65rem;
        }
        .ach-zone-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.28rem 0.65rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: var(--cbm-bg-subtle);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-card-border);
            cursor: pointer;
            transition: all .16s ease;
        }
        .ach-zone-btn:hover {
            border-color: var(--cbm-blue);
            transform: translateY(-1px);
        }
        .ach-zone-btn.is-active {
            background: var(--cbm-blue);
            color: #FFFFFF;
            border-color: var(--cbm-blue);
            box-shadow: 0 2px 8px rgba(53, 91, 245, 0.3);
        }
        .ach-zone-btn .ach-z-badge {
            background: rgba(245, 158, 11, 0.22);
            color: #d97706;
            font-size: 0.65rem;
            padding: 0.05rem 0.35rem;
            border-radius: 999px;
        }
        :root:not(.cbm-light) .ach-zone-btn .ach-z-badge {
            color: #fbbf24;
        }
        .ach-zone-btn.is-active .ach-z-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #FFFFFF;
        }

        /* Fuselage Seating Container (Aerodynamic Aircraft Body) */
        .ach-fuselage-wrapper {
            overflow-x: auto;
            padding: 2.75rem 1.25rem 2.5rem;
            display: flex;
            justify-content: flex-start;
            scrollbar-width: thin;
            position: relative;
        }
        .ach-airplane-frame {
            position: relative;
            display: flex;
            flex-direction: column;
            min-width: max-content;
            padding: 0 0.5rem;
        }
        .ach-fuselage {
            display: flex;
            align-items: stretch;
            gap: 0.35rem;
            background: var(--cbm-bg-subtle);
            border: 2.5px solid rgba(59, 130, 246, 0.42);
            border-radius: 135px 95px 95px 135px / 50% 50% 50% 50%;
            padding: 0.65rem 0.9rem;
            position: relative;
            min-width: max-content;
            box-shadow: 0 14px 32px -8px rgba(15, 23, 42, 0.14), inset 0 0 0 1px rgba(255, 255, 255, 0.12);
            z-index: 2;
        }
        :root:not(.cbm-light) .ach-fuselage {
            background: #111827;
            border-color: rgba(99, 102, 241, 0.48);
            box-shadow: 0 16px 36px -8px rgba(0, 0, 0, 0.55), inset 0 0 0 1px rgba(255, 255, 255, 0.06);
        }

        /* External Swept Wing Roots (Port & Starboard) */
        .ach-wing-root {
            position: absolute;
            background: linear-gradient(180deg, rgba(59, 130, 246, 0.16) 0%, rgba(59, 130, 246, 0.04) 100%);
            border: 2px solid rgba(59, 130, 246, 0.35);
            pointer-events: none;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.56rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: rgba(59, 130, 246, 0.78);
            text-transform: uppercase;
        }
        .ach-wing-root-starboard {
            top: -32px;
            height: 36px;
            border-bottom: none;
            border-radius: 26px 8px 0 0;
            transform: skewX(24deg);
        }
        .ach-wing-root-port {
            bottom: -32px;
            height: 36px;
            border-top: none;
            border-radius: 0 0 8px 26px;
            transform: skewX(-24deg);
            background: linear-gradient(0deg, rgba(59, 130, 246, 0.16) 0%, rgba(59, 130, 246, 0.04) 100%);
        }

        /* External Horizontal Tail Stabilizers */
        .ach-tail-stab {
            position: absolute;
            right: 28px;
            width: 82px;
            height: 24px;
            background: linear-gradient(180deg, rgba(59, 130, 246, 0.14) 0%, rgba(59, 130, 246, 0.03) 100%);
            border: 2px solid rgba(59, 130, 246, 0.32);
            pointer-events: none;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.5rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            color: rgba(59, 130, 246, 0.68);
        }
        .ach-tail-stab-starboard {
            top: -22px;
            border-bottom: none;
            border-radius: 16px 6px 0 0;
            transform: skewX(28deg);
        }
        .ach-tail-stab-port {
            bottom: -22px;
            border-top: none;
            border-radius: 0 0 6px 16px;
            transform: skewX(-28deg);
        }

        /* Nose Cone & Cockpit */
        .ach-cockpit-nose {
            width: 100px;
            border-right: 2px dashed var(--cbm-card-border);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 0.4rem 0.5rem 1.15rem;
            gap: 0.3rem;
            cursor: pointer;
            border-radius: 120px 0 0 120px / 50% 0 0 50%;
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.14) 0%, transparent 100%);
            transition: all .15s ease;
            position: relative;
        }
        .ach-cockpit-nose:hover {
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.22) 0%, rgba(59, 130, 246, 0.05) 100%);
        }
        .ach-cockpit-nose.is-active {
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.28) 0%, rgba(59, 130, 246, 0.12) 100%);
        }

        /* Forward Vestibule (Entrance, Galley, Lav A, Jumpseats) */
        .ach-fwd-vestibule {
            width: 112px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 0.15rem 0.35rem;
            border-right: 1px solid var(--cbm-card-border);
            gap: 0.35rem;
        }

        /* Aft Lavatory Column (LH & RH right behind last seats) */
        .ach-aft-lav-col {
            width: 78px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 0.15rem 0.25rem;
            border-left: 1px dashed var(--cbm-card-border);
            gap: 0.35rem;
        }

        /* Aft Vestibule (Doors L2/R2, Jumpseats FA3/FA4) */
        .ach-aft-vestibule {
            width: 96px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 0.15rem 0.3rem;
            gap: 0.35rem;
        }

        /* Rear Galley Complex */
        .ach-aft-galley-complex {
            width: 68px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.25rem;
            border-left: 1px dashed var(--cbm-card-border);
            gap: 0.35rem;
        }

        /* Tail Cone & APU Exhaust */
        .ach-tail-cone {
            width: 74px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-left: 2px dashed var(--cbm-card-border);
            border-radius: 0 85px 85px 0 / 0 50% 50% 0;
            background: linear-gradient(270deg, rgba(59, 130, 246, 0.14) 0%, transparent 100%);
            padding: 0.45rem 0.85rem 0.45rem 0.3rem;
            gap: 0.28rem;
        }

        /* Doors / Entry Nodes */
        .ach-door-node {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            padding: 0.24rem 0.3rem;
            border-radius: 4px;
            font-size: 0.6rem;
            font-weight: 800;
            border: 1.5px solid rgba(59, 130, 246, 0.4);
            background: rgba(59, 130, 246, 0.08);
            color: var(--cbm-blue);
            cursor: pointer;
            transition: all .14s ease;
            text-align: center;
            white-space: nowrap;
        }
        .ach-door-node:hover {
            border-color: var(--cbm-blue);
            background: rgba(59, 130, 246, 0.18);
        }
        .ach-door-node.is-active {
            background: var(--cbm-blue);
            color: #fff;
            border-color: var(--cbm-blue);
        }
        .ach-door-node.has-open {
            border-color: #f59e0b;
            color: #d97706;
            background: rgba(245, 158, 11, 0.18);
        }

        .ach-comp-box {
            width: 100%;
            padding: 0.4rem 0.2rem;
            border-radius: 0.45rem;
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            font-size: 0.65rem;
            font-weight: 800;
            text-align: center;
            cursor: pointer;
            transition: all .15s ease;
            color: var(--cbm-text);
        }
        .ach-comp-box:hover {
            border-color: var(--cbm-blue);
            transform: scale(1.02);
        }
        .ach-comp-box.is-active {
            background: var(--cbm-blue);
            color: #fff;
            border-color: var(--cbm-blue);
        }
        .ach-comp-box.has-open {
            border-color: #f59e0b;
            color: #d97706;
            background: rgba(245, 158, 11, 0.12);
        }
        :root:not(.cbm-light) .ach-comp-box.has-open {
            color: #fbbf24;
        }

        /* Rows and Seats Grid */
        .ach-seats-grid {
            display: flex;
            align-items: center;
            gap: 0.28rem;
        }
        .ach-seat-col-group {
            display: flex;
            flex-direction: column;
            gap: 0.22rem;
        }
        .ach-aisle-label {
            font-size: 0.62rem;
            font-weight: 800;
            font-family: monospace;
            color: var(--cbm-text-muted);
            text-align: center;
            padding: 0.18rem 0;
            background: transparent;
            min-width: 22px;
        }
        .ach-seat-btn {
            width: 26px;
            height: 24px;
            border-radius: 0.3rem;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg);
            color: var(--cbm-text);
            font-size: 0.62rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            transition: transform .14s ease, border-color .14s ease, box-shadow .14s ease;
            padding: 0;
        }
        .ach-seat-btn:hover {
            transform: scale(1.15);
            z-index: 10;
            border-color: var(--cbm-blue);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .ach-seat-btn.ach-seat-open {
            background: rgba(245, 158, 11, 0.2);
            border-color: #f59e0b;
            color: #b45309;
            box-shadow: 0 0 6px rgba(245, 158, 11, 0.45);
        }
        :root:not(.cbm-light) .ach-seat-btn.ach-seat-open {
            color: #fbbf24;
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.28);
        }
        .ach-seat-btn.ach-seat-closed {
            border-color: rgba(16, 185, 129, 0.6);
            background: rgba(16, 185, 129, 0.12);
            color: #047857;
        }
        :root:not(.cbm-light) .ach-seat-btn.ach-seat-closed {
            color: #34d399;
        }
        .ach-seat-btn.is-selected-seat {
            border-color: var(--cbm-blue) !important;
            background: var(--cbm-blue) !important;
            color: #FFFFFF !important;
            box-shadow: 0 0 10px rgba(53, 91, 245, 0.6) !important;
            transform: scale(1.18);
            z-index: 12;
        }
        .ach-seat-pulse {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #ef4444;
            animation: ach-pulse 1.6s infinite;
        }
        @keyframes ach-pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { transform: scale(1.1); box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        .ach-exit-divider {
            width: 8px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.55rem;
            color: #ef4444;
            font-weight: 900;
            border-left: 1px dotted rgba(239, 68, 68, 0.4);
            border-right: 1px dotted rgba(239, 68, 68, 0.4);
            background: rgba(239, 68, 68, 0.05);
            border-radius: 2px;
        }

        /* Source Pill */
        .ach-src-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.14rem 0.48rem;
            border-radius: 999px;
            font-size: 0.64rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            line-height: 1;
        }
        .ach-src-daily {
            background: rgba(53, 91, 245, 0.12);
            color: var(--cbm-blue);
            border: 1px solid rgba(53, 91, 245, 0.28);
        }
        .ach-src-inspection {
            background: rgba(147, 51, 234, 0.12);
            color: #9333ea;
            border: 1px solid rgba(147, 51, 234, 0.28);
        }
        :root:not(.cbm-light) .ach-src-inspection {
            color: #c084fc;
        }

        /* Window Light LED Rail */
        .ach-window-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.35rem 0.85rem;
            border-radius: 0.5rem;
            background: rgba(53, 91, 245, 0.05);
            border: 1px solid var(--cbm-card-border);
            cursor: pointer;
            transition: all .16s ease;
            margin-bottom: 0.45rem;
        }
        .ach-window-strip-rh,
        .ach-window-strip-bottom {
            margin-bottom: 0;
            margin-top: 0.45rem;
        }
        .ach-window-strip:hover {
            border-color: var(--cbm-blue);
            background: rgba(53, 91, 245, 0.1);
        }
        .ach-window-strip.is-active {
            border-color: var(--cbm-blue);
            background: rgba(53, 91, 245, 0.16);
            box-shadow: 0 0 10px rgba(53, 91, 245, 0.25);
        }
        .ach-window-strip.has-open {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.12);
        }
        .ach-light-label {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: var(--cbm-text);
        }
        .ach-light-label svg {
            width: 0.85rem;
            height: 0.85rem;
            color: var(--cbm-blue);
        }
        .ach-window-strip.has-open .ach-light-label svg {
            color: #d97706;
        }
        .ach-window-dots {
            display: flex;
            align-items: center;
            gap: 4px;
            flex: 1;
            margin: 0 0.8rem;
            overflow: hidden;
        }
        .ach-wdot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: rgba(53, 91, 245, 0.4);
            display: inline-block;
        }
        .ach-window-strip.has-open .ach-wdot {
            background: #f59e0b;
        }
        .ach-light-status {
            font-size: 0.65rem;
            font-weight: 800;
            color: #10b981;
            padding: 0.1rem 0.4rem;
            border-radius: 4px;
            background: rgba(16, 185, 129, 0.1);
        }

        /* Ceiling Light Central Aisle Rail */
        .ach-ceiling-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            padding: 0.2rem 0.5rem;
            border-radius: 999px;
            font-size: 0.62rem;
            font-weight: 800;
            background: var(--cbm-bg-subtle);
            border: 1px dashed var(--cbm-card-border);
            color: var(--cbm-text-muted);
            cursor: pointer;
            transition: all .16s ease;
        }
        .ach-ceiling-badge svg {
            width: 0.75rem;
            height: 0.75rem;
        }
        .ach-ceiling-badge:hover {
            border-color: var(--cbm-blue);
            color: var(--cbm-blue);
        }
        .ach-ceiling-badge.is-active {
            background: var(--cbm-blue);
            color: #FFFFFF;
            border-style: solid;
            border-color: var(--cbm-blue);
        }
        .ach-ceiling-badge.has-open {
            background: rgba(245, 158, 11, 0.15);
            color: #d97706;
            border-color: #f59e0b;
            border-style: solid;
        }

        /* Business Class Seats (Rows 1-3, 2-2) */
        .ach-seat-btn.ach-business-seat {
            width: 32px;
            height: 28px;
            border-radius: 0.4rem;
            font-size: 0.68rem;
            font-weight: 900;
            border: 1.5px solid rgba(53, 91, 245, 0.35);
            background: rgba(53, 91, 245, 0.08);
            color: var(--cbm-text);
        }
        :root:not(.cbm-light) .ach-seat-btn.ach-business-seat {
            background: rgba(53, 91, 245, 0.15);
            border-color: rgba(99, 102, 241, 0.5);
        }
        .ach-seat-btn.ach-business-seat:hover {
            border-color: var(--cbm-blue);
            transform: scale(1.15);
        }

        /* Class Divider Curtain */
        .ach-curtain-divider {
            width: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0.25rem 0.1rem;
            border-radius: 4px;
            border: 1px dashed rgba(245, 158, 11, 0.4);
            background: rgba(245, 158, 11, 0.06);
            transition: all .16s ease;
            position: relative;
        }
        .ach-curtain-divider:hover {
            border-color: var(--cbm-blue);
            background: rgba(53, 91, 245, 0.1);
        }
        .ach-curtain-divider.is-active {
            background: var(--cbm-blue);
            border-color: var(--cbm-blue);
            color: #fff;
        }
        .ach-curtain-divider.has-open {
            border-color: #f59e0b;
            background: rgba(245, 158, 11, 0.2);
        }
        .ach-curtain-icon svg {
            width: 0.9rem;
            height: 0.9rem;
            color: #d97706;
        }
        .ach-curtain-text {
            writing-mode: vertical-rl;
            text-orientation: mixed;
            transform: rotate(180deg);
            font-size: 0.55rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: var(--cbm-text-muted);
            margin-top: 0.35rem;
        }

        /* Equipment / Service Nodes */
        .ach-equip-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.2rem 0.35rem;
            border-radius: 4px;
            font-size: 0.58rem;
            font-weight: 800;
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            color: var(--cbm-text);
            cursor: pointer;
            transition: all .14s ease;
            width: 100%;
            text-align: center;
        }
        .ach-equip-badge:hover {
            border-color: var(--cbm-blue);
        }
        .ach-equip-badge.is-active {
            background: var(--cbm-blue);
            color: #fff;
            border-color: var(--cbm-blue);
        }
        .ach-equip-badge.has-open {
            border-color: #f59e0b;
            color: #d97706;
            background: rgba(245, 158, 11, 0.14);
        }

        /* OEM Aircraft Blueprint Selector */
        .ach-layout-pill {
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg);
            color: var(--cbm-text-muted);
            border-radius: 999px;
            padding: 0.24rem 0.7rem;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            transition: all .16s ease;
            white-space: nowrap;
        }
        .ach-layout-pill:hover {
            border-color: var(--cbm-blue);
            color: var(--cbm-text);
        }
        .ach-layout-pill.is-active {
            background: var(--cbm-blue);
            color: #FFFFFF;
            border-color: var(--cbm-blue);
            box-shadow: 0 1px 6px rgba(53, 91, 245, 0.35);
        }

        /* ATR 72 Forward Cargo Compartment */
        .ach-cargo-box {
            width: 105px;
            border-right: 2px dashed var(--cbm-card-border);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 0.35rem;
            gap: 0.35rem;
            background: rgba(245, 158, 11, 0.05);
            cursor: pointer;
            transition: background-color .15s ease;
        }
        .ach-cargo-box:hover {
            background: rgba(245, 158, 11, 0.12);
        }
        .ach-cargo-box.is-active {
            border-color: var(--cbm-blue);
            background: rgba(53, 91, 245, 0.12);
        }
        .ach-prop-line {
            font-size: 0.52rem;
            font-weight: 800;
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
            border: 1px dashed rgba(239, 68, 68, 0.4);
            padding: 0.12rem 0.35rem;
            border-radius: 3px;
            letter-spacing: 0.04em;
            text-align: center;
            width: 100%;
        }

        /* Widebody Mid-Service Station (A330 Doors 2 & 3) */
        .ach-mid-service-block {
            width: 72px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-around;
            padding: 0.3rem 0.2rem;
            margin: 0 0.35rem;
            border-left: 2px dashed var(--cbm-card-border);
            border-right: 2px dashed var(--cbm-card-border);
            background: var(--cbm-card-bg);
            gap: 0.3rem;
        }

        /* Mid-Cabin Exit Door Block (B739ER Door 3L/3R) */
        .ach-mid-exit-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 0 0.25rem;
            margin: 0 0.2rem;
            border-left: 1.5px dashed #f59e0b;
            border-right: 1.5px dashed #f59e0b;
            background: rgba(245, 158, 11, 0.06);
            border-radius: 4px;
        }
        .ach-mid-exit-tag {
            font-size: 0.52rem;
            font-weight: 900;
            letter-spacing: 0.04em;
            color: #d97706;
            padding: 0.1rem 0.25rem;
            border-radius: 3px;
            background: rgba(245, 158, 11, 0.18);
            cursor: pointer;
            text-align: center;
            white-space: nowrap;
        }

        /* Exterior Blueprint (R11) */
        .ach-ext-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 0.75rem;
            margin-top: 0.85rem;
        }
        .ach-ext-group-card {
            background: var(--cbm-bg-subtle);
            border: 1px solid var(--cbm-card-border);
            border-radius: 0.85rem;
            padding: 0.8rem 0.9rem;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            transition: border-color .15s ease;
        }
        .ach-ext-group-card.has-open {
            border-color: rgba(245, 158, 11, 0.65);
        }
        .ach-ext-group-card.is-active {
            border-color: var(--cbm-blue);
            box-shadow: 0 0 0 2px rgba(53, 91, 245, 0.2);
        }
        .ach-ext-group-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            cursor: pointer;
        }
        .ach-ext-area-list {
            display: flex;
            flex-direction: column;
            gap: 0.32rem;
        }
        .ach-ext-node {
            position: relative;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            padding: 0.36rem 0.6rem;
            border-radius: 0.5rem;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg);
            color: var(--cbm-text);
            font-size: 0.72rem;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
            transition: all .14s ease;
        }
        .ach-ext-node:hover {
            border-color: var(--cbm-blue);
            transform: translateY(-1px);
        }
        .ach-ext-node.has-open {
            background: rgba(245, 158, 11, 0.16);
            border-color: #f59e0b;
            color: #b45309;
        }
        :root:not(.cbm-light) .ach-ext-node.has-open {
            background: rgba(245, 158, 11, 0.22);
            color: #fbbf24;
        }
        .ach-ext-node.has-closed {
            background: rgba(16, 185, 129, 0.12);
            border-color: rgba(16, 185, 129, 0.6);
            color: #047857;
        }
        :root:not(.cbm-light) .ach-ext-node.has-closed {
            color: #34d399;
        }
        .ach-ext-node.is-active {
            background: var(--cbm-blue) !important;
            border-color: var(--cbm-blue) !important;
            color: #FFFFFF !important;
        }
        .ach-ext-svg-wrap {
            margin-top: 0.85rem;
            padding: 0.9rem 1rem;
            border-radius: 0.9rem;
            background: var(--cbm-bg-subtle);
            border: 1px solid var(--cbm-card-border);
            overflow-x: auto;
        }
        .ach-ext-svg-zone {
            cursor: pointer;
            transition: opacity .15s ease, fill .15s ease, stroke .15s ease, filter .15s ease;
        }
        .ach-ext-svg-zone:hover {
            filter: brightness(1.12);
        }
        .ach-ext-svg-label {
            pointer-events: none;
            user-select: none;
            fill: var(--cbm-text);
        }
        .ach-ext-svg-sub {
            pointer-events: none;
            user-select: none;
            fill: var(--cbm-text-muted);
        }
        .ach-ext-svg-decor {
            pointer-events: none;
        }
        .ach-ext-view-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            padding: 0.2rem;
            border-radius: 999px;
            background: var(--cbm-bg-subtle);
            border: 1px solid var(--cbm-card-border);
        }
        .ach-ext-view-btn {
            border: none;
            border-radius: 999px;
            padding: 0.24rem 0.65rem;
            font-size: 0.68rem;
            font-weight: 700;
            cursor: pointer;
            background: transparent;
            color: var(--cbm-text-muted);
            transition: all .15s ease;
        }
        .ach-ext-view-btn.is-active {
            background: var(--cbm-blue);
            color: #ffffff;
        }
        .ach-detail-hero {
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 1.25rem;
            padding: 1.25rem 1.5rem;
        }
        .ach-detail-hero-main {
            min-width: 0;
            flex: 1 1 280px;
        }
        .ach-pill-group {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            flex-wrap: wrap;
            max-width: 100%;
            background: var(--cbm-bg-subtle);
            border: 1px solid var(--cbm-card-border);
            border-radius: 0.85rem;
            padding: 0.2rem;
        }
        .ach-health-box {
            display: flex;
            align-items: center;
            gap: 1.1rem;
            background: var(--cbm-bg-subtle);
            border: 1px solid var(--cbm-card-border);
            padding: 0.85rem 1.25rem;
            border-radius: 1rem;
            flex-shrink: 0;
        }
        .ach-search-field {
            flex: 1 1 220px;
            min-width: 0;
        }
        .ach-fleet-card {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 1.125rem;
            padding: 0.9rem 1rem;
            box-shadow: var(--cbm-card-shadow);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            cursor: pointer;
        }
        .cbm-light .ach-fleet-card {
            background: #FFFFFF;
            border-color: #DEE0ED;
        }
        @media (max-width: 767px) {
            .ach-row-open td:first-child {
                box-shadow: none !important;
            }
            .ach-detail-hero {
                padding: 1rem;
                gap: 1rem;
            }
            .ach-detail-hero-main {
                width: 100%;
            }
            .ach-health-box {
                width: 100%;
                padding: 0.75rem 1rem;
            }
            .ach-blueprint-card {
                padding: 0.85rem !important;
                max-width: 100%;
                overflow: hidden;
            }
            .mod-toolbar .mod-filters {
                width: 100%;
            }
            .mod-toolbar .cbm-select-control {
                width: 100%;
                min-width: 0;
            }
        }
    </style>

    {{-- ========================================================== --}}
    {{-- VIEW 1: SIMPLE MASTER AIRCRAFT DIRECTORY                   --}}
    {{-- ========================================================== --}}
    @if($viewMode === 'list')
        <div wire:key="ach-view-list">
        <div class="mod-header" style="margin-bottom: 1.25rem;">
            <div class="mod-title-block">
                <span class="mod-title-accent mod-title-accent-lavender">
                    FLEET &bull; MONITORING
                </span>
                <h1 class="mod-title" style="margin-top: 0.25rem;">Aircraft History</h1>
                <p class="mod-subtitle">Pilih pesawat untuk melihat monitoring defect open, denah kabin, riwayat pekerjaan, findings, dan log teknisi.</p>
            </div>
        </div>

        <div class="mod-card">
            {{-- Region Tabs (auto-default sesuai lokasi user; Smart Search tetap lintas region) --}}
            @if(! empty($regionTabs))
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.65rem;padding:0.8rem 1rem;border-bottom:1px solid var(--cbm-card-border);background:var(--cbm-bg-subtle);">
                    <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;" role="tablist" aria-label="Filter region pesawat">
                        @foreach($regionTabs as $rt)
                            @php $isRegActive = ($activeRegion === $rt['code']); @endphp
                            <button
                                type="button"
                                wire:key="reg-tab-{{ $rt['code'] }}"
                                wire:click="setRegion('{{ $rt['code'] }}')"
                                style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.38rem 0.78rem;border-radius:999px;font-size:0.76rem;font-weight:700;cursor:pointer;transition:all .15s ease;border:1px solid {{ $isRegActive ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }};background:{{ $isRegActive ? 'var(--cbm-blue)' : 'var(--cbm-card-bg)' }};color:{{ $isRegActive ? '#fff' : 'var(--cbm-text)' }};"
                            >
                                <span>{{ $rt['name'] }}@if($rt['prefix'] !== '') <span style="opacity:.82;">({{ $rt['prefix'] }})</span>@endif</span>
                                <span style="font-size:0.68rem;padding:0.08rem 0.42rem;border-radius:999px;background:{{ $isRegActive ? 'rgba(255,255,255,.22)' : 'var(--cbm-bg-subtle)' }};color:{{ $isRegActive ? '#fff' : 'var(--cbm-text-muted)' }};">
                                    {{ number_format($rt['count']) }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    @if($activeRegion !== 'ALL' && ! empty($foreignRegsInRegion) && $search === '')
                        <button
                            type="button"
                            wire:click="toggleForeignInRegion"
                            style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.34rem 0.72rem;border-radius:999px;font-size:0.73rem;font-weight:700;cursor:pointer;border:1px solid {{ $includeForeignInRegion ? '#d97706' : 'rgba(245,158,11,.45)' }};background:{{ $includeForeignInRegion ? 'rgba(245,158,11,.2)' : 'rgba(245,158,11,.08)' }};color:#d97706;"
                        >
                            <span>Pesawat asing dikerjakan di {{ $activeRegionName }} ({{ count($foreignRegsInRegion) }})</span>
                            @if($includeForeignInRegion)
                                <span>&#10003;</span>
                            @endif
                        </button>
                    @endif
                </div>
            @endif

            @if($isCrossRegionSearch)
                <div style="padding:0.5rem 1rem;background:rgba(59,130,246,.08);border-bottom:1px solid rgba(59,130,246,.2);font-size:0.75rem;color:var(--cbm-blue);font-weight:600;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
                    <span>Hasil pencarian &ldquo;{{ $search }}&rdquo; menampilkan pesawat dari lintas region.</span>
                    <button type="button" wire:click="setRegion('ALL')" style="background:none;border:none;color:var(--cbm-blue);text-decoration:underline;font-weight:700;cursor:pointer;font-size:0.74rem;">
                        Buka Semua Region
                    </button>
                </div>
            @endif

            {{-- Toolbar Filter --}}
            <div class="mod-toolbar">
                <div class="mod-filters" style="align-items: center;">
                    <div class="mod-field mod-field-search ach-search-field">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari registrasi (lintas region)..." class="mod-search-input">
                    </div>

                    <select wire:model.live="filterAoc" class="cbm-select-control">
                        <option value="">Semua Operator</option>
                        @foreach($availableAocs as $aocOpt)
                            <option value="{{ $aocOpt }}">{{ $aocOpt }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="filterType" class="cbm-select-control">
                        <option value="">Semua Tipe Pesawat</option>
                        @foreach($availableTypes as $typeOpt)
                            <option value="{{ $typeOpt }}">{{ $typeOpt }}</option>
                        @endforeach
                    </select>

                    @if($rotationSnapshot['has_rotation'] ?? false)
                        <select wire:model.live="filterRotationStatus" class="cbm-select-control">
                            <option value="">Semua Status Rotasi</option>
                            <option value="in_rotation">Di Rotasi (Semua)</option>
                            <option value="operate">Operate</option>
                            <option value="standby">Standby</option>
                            <option value="aog_maint">AOG / Maintenance</option>
                            <option value="non_rotation">Non-Rotasi</option>
                        </select>
                    @endif

                    @if($search !== '' || $filterAoc !== '' || $filterType !== '' || $filterRotationStatus !== '' || $includeForeignInRegion)
                        <button type="button" wire:click="resetFilters" class="wf-btn wf-btn-xs">
                            Reset
                        </button>
                    @endif
                </div>

                <div class="mod-meta">
                    <span class="mod-record-count">
                        {{ number_format($fleetList->total()) }} Pesawat
                    </span>
                </div>
            </div>

            {{-- Fleet Table --}}
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th style="width: 12rem;">AIRCRAFT REG</th>
                            <th style="width: 11rem;">AIRCRAFT TYPE</th>
                            <th>OPERATOR</th>
                            <th style="width: 18rem;">OPEN (NSRDI / CML) &amp; MH</th>
                            <th style="width: 13.5rem;">AC CONDITION</th>
                            <th style="text-align: right; width: 9rem;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fleetList as $ac)
                            @php
                                $reg = $ac->registration ?? '-';
                                $regKey = strtoupper(trim((string) $reg));
                                $type = $ac->canonical_type ?: ($ac->tipe ?: ($ac->type_raw ?: '-'));
                                $operator = $ac->maskapai ?: 'LION GROUP';
                                $acStat = $fleetOpenStats[$regKey] ?? ['nsrdi_open' => 0, 'cml_open' => 0, 'total_mh' => 0.0];
                                $rotInfo = $fleetRotationMap[$regKey] ?? null;
                                $isNonRot = (bool) ($rotInfo['is_non_rotation'] ?? false);
                                $rotMeta = ($rotationSnapshot['has_rotation'] ?? false) && $rotInfo
                                    ? ($isNonRot
                                        ? ['label' => 'NON-ROTASI', 'bg' => 'rgba(100,116,139,0.16)', 'color' => '#64748b', 'border' => 'rgba(100,116,139,0.32)']
                                        : \App\Services\Acsc\AcscRotationStatusService::badgeMeta($rotInfo['status']))
                                    : null;
                                $showCountryBadge = $activeRegion === 'ALL' || $isCrossRegionSearch || ($ac->worked_in_region ?? false) || ($ac->country_code !== $activeRegion);
                                $cond = $fleetConditionMap[\App\Services\Ict\IctFindingMatcher::normalizeRegistration($reg)] ?? null;
                                $condColor = $cond ? match ($cond['grade']) {
                                    'A' => '#10b981',
                                    'B' => '#0284c7',
                                    'C' => '#d97706',
                                    default => '#ef4444',
                                } : '#64748b';
                            @endphp
                            <tr wire:key="ac-{{ $reg }}" wire:click="inspectAircraft('{{ $reg }}')" class="ach-fleet-row">
                                <td>
                                    <div style="display:flex;flex-direction:column;gap:0.2rem;align-items:flex-start;">
                                        <span style="font-family: monospace; font-size: 0.95rem; font-weight: 800; letter-spacing: 0.04em; color: var(--cbm-blue);">
                                            {{ $reg }}
                                        </span>
                                        <div style="display:flex;align-items:center;gap:0.28rem;flex-wrap:wrap;">
                                            @if($rotMeta)
                                                <span style="display:inline-flex;align-items:center;padding:0.08rem 0.42rem;border-radius:999px;font-size:0.62rem;font-weight:800;background:{{ $rotMeta['bg'] }};color:{{ $rotMeta['color'] }};border:1px solid {{ $rotMeta['border'] }};">
                                                    {{ $rotMeta['label'] }}
                                                </span>
                                            @endif
                                            @if($showCountryBadge)
                                                <span class="ach-sta-chip" style="font-size:0.6rem;padding:0.06rem 0.36rem;">
                                                    {{ $ac->country_label }}
                                                </span>
                                            @endif
                                            @if(($ac->worked_in_region ?? false) && $ac->country_code !== $activeRegion)
                                                <span style="font-size:0.6rem;font-weight:700;padding:0.06rem 0.36rem;border-radius:999px;background:rgba(245,158,11,.15);color:#d97706;border:1px solid rgba(245,158,11,.35);">
                                                    Dikerjakan di {{ $activeRegionName }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="ach-sta-chip" style="font-size: 0.74rem;">
                                        {{ $type }}
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: var(--cbm-text);">
                                        {{ $operator }}
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <span class="ach-status-pill {{ $acStat['nsrdi_open'] > 0 ? 'ach-status-open' : 'ach-status-closed' }}" style="font-size: 0.68rem;">
                                            NSRDI Open: {{ $acStat['nsrdi_open'] }}
                                        </span>
                                        <span class="ach-status-pill {{ $acStat['cml_open'] > 0 ? 'ach-status-open' : 'ach-status-closed' }}" style="font-size: 0.68rem;">
                                            CML Open: {{ $acStat['cml_open'] }}
                                        </span>
                                        @if($acStat['total_mh'] > 0)
                                            <span class="ach-sta-chip" style="font-size: 0.68rem; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue); border-color: rgba(53, 91, 245, 0.25);">
                                                {{ rtrim(rtrim(number_format((float) $acStat['total_mh'], 2, '.', ''), '0'), '.') }} MH
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($cond)
                                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                            <span style="font-weight: 800; font-size: 0.86rem; color: {{ $condColor }};">
                                                {{ number_format((float) $cond['final_score'], 1) }}%
                                            </span>
                                            <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 800; background: {{ $condColor }}1f; color: {{ $condColor }}; border-color: {{ $condColor }}44;">
                                                Grade {{ $cond['grade'] }}
                                            </span>
                                            @if($cond['rank'] !== null)
                                                <span style="font-size: 0.68rem; font-weight: 700; color: var(--cbm-text-muted);">
                                                    #{{ $cond['rank'] }}
                                                </span>
                                            @endif
                                            @if($cond['vip_ready'])
                                                <span class="ach-status-pill ach-status-closed" style="font-size: 0.64rem;">VIP</span>
                                            @elseif($cond['is_grounded'])
                                                <span class="ach-status-pill ach-status-open" style="font-size: 0.64rem;">AOG/MX</span>
                                            @endif
                                        </div>
                                    @else
                                        <span style="font-size: 0.75rem; color: var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <button
                                        type="button"
                                        wire:click.stop="inspectAircraft('{{ $reg }}')"
                                        class="ach-inspect-btn"
                                        title="Buka detail riwayat dan monitoring defect untuk {{ $reg }}"
                                    >
                                        <span>Detail</span>
                                        <span class="ach-inspect-arrow">
                                            <svg style="width:0.8rem;height:0.8rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
                                        </span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr wire:key="ac-empty">
                                <td colspan="6">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Pesawat tidak ditemukan</div>
                                        <div class="mod-empty-sub">Coba ubah kata kunci pencarian atau reset filter.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Fleet Cards --}}
            <div class="mcard-mobile-list" aria-label="Daftar kartu direktori pesawat">
                @forelse($fleetList as $ac)
                    @php
                        $reg = $ac->registration ?? '-';
                        $regKey = strtoupper(trim((string) $reg));
                        $type = $ac->canonical_type ?: ($ac->tipe ?: ($ac->type_raw ?: '-'));
                        $operator = $ac->maskapai ?: 'LION GROUP';
                        $acStat = $fleetOpenStats[$regKey] ?? ['nsrdi_open' => 0, 'cml_open' => 0, 'total_mh' => 0.0];
                        $rotInfoM = $fleetRotationMap[$regKey] ?? null;
                        $isNonRotM = (bool) ($rotInfoM['is_non_rotation'] ?? false);
                        $rotMetaM = ($rotationSnapshot['has_rotation'] ?? false) && $rotInfoM
                            ? ($isNonRotM
                                ? ['label' => 'NON-ROTASI', 'bg' => 'rgba(100,116,139,0.16)', 'color' => '#64748b', 'border' => 'rgba(100,116,139,0.32)']
                                : \App\Services\Acsc\AcscRotationStatusService::badgeMeta($rotInfoM['status']))
                            : null;
                        $showCountryBadgeM = $activeRegion === 'ALL' || $isCrossRegionSearch || ($ac->worked_in_region ?? false) || ($ac->country_code !== $activeRegion);
                        $cond = $fleetConditionMap[\App\Services\Ict\IctFindingMatcher::normalizeRegistration($reg)] ?? null;
                        $condColor = $cond ? match ($cond['grade']) {
                            'A' => '#10b981',
                            'B' => '#0284c7',
                            'C' => '#d97706',
                            default => '#ef4444',
                        } : '#64748b';
                    @endphp
                    <div wire:key="ac-card-{{ $reg }}" wire:click="inspectAircraft('{{ $reg }}')" class="ach-fleet-card">
                        <div style="min-width: 0; flex: 1;">
                            <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                                <span style="font-family: monospace; font-size: 1rem; font-weight: 800; letter-spacing: 0.04em; color: var(--cbm-blue);">
                                    {{ $reg }}
                                </span>
                                @if($rotMetaM)
                                    <span style="display:inline-flex;align-items:center;padding:0.08rem 0.42rem;border-radius:999px;font-size:0.62rem;font-weight:800;background:{{ $rotMetaM['bg'] }};color:{{ $rotMetaM['color'] }};border:1px solid {{ $rotMetaM['border'] }};">
                                        {{ $rotMetaM['label'] }}
                                    </span>
                                @endif
                                @if($showCountryBadgeM)
                                    <span class="ach-sta-chip" style="font-size:0.6rem;padding:0.06rem 0.36rem;">
                                        {{ $ac->country_label }}
                                    </span>
                                @endif
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                <span class="ach-sta-chip" style="font-size: 0.72rem;">{{ $type }}</span>
                                <span style="font-size: 0.78rem; font-weight: 600; color: var(--cbm-text-muted);">{{ $operator }}</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.35rem;">
                                @if($cond)
                                    <span class="ach-sta-chip" style="font-size: 0.66rem; font-weight: 800; background: {{ $condColor }}1f; color: {{ $condColor }}; border-color: {{ $condColor }}44;">
                                        AC Condition: {{ number_format((float) $cond['final_score'], 1) }}% (Grade {{ $cond['grade'] }})
                                    </span>
                                    @if($cond['vip_ready'])
                                        <span class="ach-status-pill ach-status-closed" style="font-size: 0.64rem;">VIP</span>
                                    @endif
                                @endif
                                <span class="ach-status-pill {{ $acStat['nsrdi_open'] > 0 ? 'ach-status-open' : 'ach-status-closed' }}" style="font-size: 0.66rem;">
                                    NSRDI Open: {{ $acStat['nsrdi_open'] }}
                                </span>
                                <span class="ach-status-pill {{ $acStat['cml_open'] > 0 ? 'ach-status-open' : 'ach-status-closed' }}" style="font-size: 0.66rem;">
                                    CML Open: {{ $acStat['cml_open'] }}
                                </span>
                                @if($acStat['total_mh'] > 0)
                                    <span class="ach-sta-chip" style="font-size: 0.66rem; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                                        {{ rtrim(rtrim(number_format((float) $acStat['total_mh'], 2, '.', ''), '0'), '.') }} MH
                                    </span>
                                @endif
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click.stop="inspectAircraft('{{ $reg }}')"
                            class="ach-inspect-btn"
                            title="Buka detail riwayat dan monitoring defect untuk {{ $reg }}"
                        >
                            <span>Detail</span>
                            <span class="ach-inspect-arrow">
                                <svg style="width:0.8rem;height:0.8rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
                            </span>
                        </button>
                    </div>
                @empty
                    <div class="mcard-empty">
                        <div class="mod-empty-title">Pesawat tidak ditemukan</div>
                        <div class="mod-empty-sub">Coba ubah kata kunci pencarian atau reset filter.</div>
                    </div>
                @endforelse
            </div>

            @if($fleetList->hasPages())
                <div class="mod-pagination">
                    {{ $fleetList->links() }}
                </div>
            @endif
        </div>
        </div>
    @elseif($viewMode === 'detail')
        @php
            $acType = $selectedAircraft?->tipe ?: ($selectedAircraft?->type_raw ?: ($acscSummary?->type ?: '-'));
            $acOperator = $selectedAircraft?->maskapai ?: ($acscSummary?->operator ?: 'LION GROUP');
            $hasSurveillance = (bool) ($healthData['has_surveillance'] ?? false);
            $surveillanceScoreText = $hasSurveillance ? rtrim(rtrim(number_format((float) $healthData['score'], 2, '.', ''), '0'), '.') : '-';
            $initialKind = $detailSeat !== '' ? 'seat' : ($detailZone !== '' ? 'zone' : ($detailExteriorArea !== '' ? 'ext_area' : ($detailExteriorGroup !== '' ? 'ext_group' : '')));
            $initialKey = $detailSeat !== '' ? $detailSeat : ($detailZone !== '' ? $detailZone : ($detailExteriorArea !== '' ? $detailExteriorArea : $detailExteriorGroup));
            $initialLabel = $detailSeat !== '' ? 'Kursi ' . $detailSeat : ($detailZone !== '' ? strtoupper(str_replace('_', ' ', $detailZone)) : ($detailExteriorArea !== '' ? strtoupper(str_replace('_', ' ', $detailExteriorArea)) : ($detailExteriorGroup !== '' ? strtoupper(str_replace('_', ' ', $detailExteriorGroup)) : '')));
            $initialBpTab = ($detailExteriorArea !== '' || $detailExteriorGroup !== '') ? 'exterior' : 'both';
        @endphp
        <div
            wire:key="ach-view-detail-{{ $selectedReg }}-{{ $periodDays }}"
            data-ach-records="{{ base64_encode(json_encode($allDetailRecordsForClient ?? [], JSON_UNESCAPED_UNICODE)) }}"
            x-data="{
                viewMode: @js($cabinViewMode),
                blueprintTab: @js($initialBpTab),
                selectedKind: @js($initialKind),
                selectedKey: @js($initialKey),
                selectedCarpetPn: '',
                selectedLabel: @js($initialLabel),
                panelFilter: 'all',
                records: [],
                init() {
                    try {
                        const raw = this.$el.dataset.achRecords || '';
                        if (raw) {
                            const bytes = Uint8Array.from(atob(raw), c => c.charCodeAt(0));
                            this.records = JSON.parse(new TextDecoder().decode(bytes)) || [];
                        }
                    } catch (e) {
                        this.records = [];
                    }
                },
                pickSeat(seatId, label) {
                    const key = String(seatId || '').toUpperCase().trim();
                    if (this.selectedKind === 'seat' && this.selectedKey === key) {
                        this.clearPicked();
                        return;
                    }
                    this.selectedKind = 'seat';
                    this.selectedKey = key;
                    this.selectedLabel = label || ('Kursi ' + key);
                    this.panelFilter = 'all';
                    this.$nextTick(() => {
                        const el = document.getElementById('ach-inspector-cabin');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    });
                },
                pickZone(zoneKey, label) {
                    const key = String(zoneKey || '').trim();
                    if (this.selectedKind === 'zone' && this.selectedKey === key) {
                        this.clearPicked();
                        return;
                    }
                    this.selectedKind = 'zone';
                    this.selectedKey = key;
                    this.selectedLabel = label || key.toUpperCase().replace(/_/g, ' ');
                    this.panelFilter = 'all';
                    this.$nextTick(() => {
                        const el = document.getElementById('ach-inspector-cabin');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    });
                },
                pickExtArea(areaKey, label) {
                    const key = String(areaKey || '').trim();
                    if (this.selectedKind === 'ext_area' && this.selectedKey === key) {
                        this.clearPicked();
                        return;
                    }
                    this.selectedKind = 'ext_area';
                    this.selectedKey = key;
                    this.selectedLabel = label || key.toUpperCase().replace(/_/g, ' ');
                    this.panelFilter = 'all';
                    this.$nextTick(() => {
                        const el = document.getElementById('ach-inspector-exterior');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    });
                },
                pickExtGroup(groupKey, label) {
                    const key = String(groupKey || '').trim();
                    if (this.selectedKind === 'ext_group' && this.selectedKey === key) {
                        this.clearPicked();
                        return;
                    }
                    this.selectedKind = 'ext_group';
                    this.selectedKey = key;
                    this.selectedLabel = label || key.toUpperCase().replace(/_/g, ' ');
                    this.panelFilter = 'all';
                    this.$nextTick(() => {
                        const el = document.getElementById('ach-inspector-exterior');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    });
                },
                pickCarpetPanel(code, pn, label) {
                    const key = String(code || '').trim().toUpperCase();
                    if (this.selectedKind === 'carpet' && this.selectedKey === key) {
                        this.clearPicked();
                        return;
                    }
                    this.selectedKind = 'carpet';
                    this.selectedKey = key;
                    this.selectedCarpetPn = String(pn || '').trim().toUpperCase();
                    this.selectedLabel = label || ('Karpet Panel ' + key);
                    this.panelFilter = 'all';
                    this.$nextTick(() => {
                        const el = document.getElementById('ach-inspector-carpet');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    });
                },
                clearPicked() {
                    this.selectedKind = '';
                    this.selectedKey = '';
                    this.selectedCarpetPn = '';
                    this.selectedLabel = '';
                    this.panelFilter = 'all';
                },
                matchesLocation(r) {
                    if (!this.selectedKind || !this.selectedKey) return false;
                    const k = this.selectedKey;
                    if (this.selectedKind === 'seat') {
                        return String(r.seat_no || '').toUpperCase() === k;
                    }
                    if (this.selectedKind === 'carpet') {
                        const cz = String(r.cabin_zone || '').toLowerCase();
                        const cmp = String(r.cabin_component || '').toLowerCase();
                        const text = (String(r.description || '') + ' ' + String(r.area || '') + ' ' + String(r.part_number || '') + ' ' + String(r.remarks || '')).toUpperCase();
                        const isCarpet = cz === 'carpet' || cmp.startsWith('carpet') || text.includes('CARPET') || text.includes('KARPET');
                        if (!isCarpet) return false;
                        if (this.selectedCarpetPn && text.includes(this.selectedCarpetPn)) return true;
                        const parts = k.split('/').filter(Boolean);
                        for (const tok of parts) {
                            if (cmp === 'carpet_' + tok.toLowerCase()) return true;
                            const rx = new RegExp('\\b' + tok.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\b');
                            if (rx.test(text)) return true;
                        }
                        return false;
                    }
                    if (this.selectedKind === 'ext_area') {
                        return (r.exterior_area || '') === k;
                    }
                    if (this.selectedKind === 'ext_group') {
                        return (r.exterior_group || '') === k;
                    }
                    if (this.selectedKind === 'zone') {
                        const z = k;
                        const cz = r.cabin_zone || '';
                        const cmp = r.cabin_component || '';
                        const row = Number(r.seat_row || 0);
                        if (z === 'carpet') {
                            const txt = (String(r.description || '') + ' ' + String(r.area || '')).toUpperCase();
                            return cz === 'carpet' || cmp.startsWith('carpet') || txt.includes('CARPET') || txt.includes('KARPET');
                        }
                        if (z === 'business') return cz === 'business' || (row >= 1 && row <= 3) || cmp === 'business';
                        if (z === 'zone_a') return cz === 'zone_a' || cz === 'business' || (row >= 1 && row <= 10);
                        if (z === 'zone_b') return cz === 'zone_b' || (row >= 11 && row <= 20);
                        if (z === 'zone_c') return cz === 'zone_c' || (row >= 21 && row <= 56);
                        if (z === 'lighting') return cz === 'lighting' || cmp.includes('light');
                        if (z === 'window_light_lh') return cmp === 'window_light_lh' || cmp === 'window_light';
                        if (z === 'window_light_rh') return cmp === 'window_light_rh' || cmp === 'window_light';
                        if (z === 'ceiling_light') return cmp === 'ceiling_light';
                        if (z === 'entry_light_fwd') return cmp === 'entry_light_fwd' || cmp.includes('entry_light');
                        if (z === 'entry_light_aft') return cmp === 'entry_light_aft' || cmp.includes('entry_light');
                        if (z === 'emergency') return cz === 'emergency' || ['pob', 'pob_fwd', 'pob_aft', 'fak', 'fak_fwd', 'fak_aft', 'emergency_gear'].includes(cmp);
                        if (z === 'fak') return ['fak', 'fak_fwd', 'fak_aft'].includes(cmp);
                        if (z === 'pob') return ['pob', 'pob_fwd', 'pob_aft'].includes(cmp);
                        if (z === 'curtain' || z === 'curtain_divider' || z === 'curtain_fwd' || z === 'curtain_aft') return cz === 'curtain' || cmp.includes('curtain');
                        if (z === 'lav_a') return cmp === 'lav_a' || cz === 'fwd_lav';
                        if (z === 'lav_b') return cmp === 'lav_b' || cz === 'aft_lav';
                        if (z === 'lav_c') return cmp === 'lav_c' || cz === 'aft_lav';
                        if (z === 'aft_lav') return ['lav_b', 'lav_c', 'aft_lav', 'lavatory'].includes(cmp) || cz === 'aft_lav';
                        if (z === 'jumpseat') return ['fa1', 'fa2', 'fa3', 'fa4', 'jumpseat'].includes(cmp) || cz === 'jumpseat';
                        if (z === 'mid_lav') return cz === 'mid_lav' || cmp.includes('mid_lav');
                        if (z === 'mid_exit') return cz === 'mid_exit' || cmp === 'mid_exit';
                        if (z === 'fwd_cargo') return cz === 'fwd_cargo' || cmp === 'fwd_cargo';
                        return cz === z || cmp === z;
                    }
                    return false;
                },
                get matchedAll() {
                    if (!this.selectedKind || !this.selectedKey) return [];
                    return this.records.filter(r => this.matchesLocation(r));
                },
                get matchedOpenCount() {
                    return this.matchedAll.filter(r => r.state === 'open').length;
                },
                get matchedClosedCount() {
                    return this.matchedAll.filter(r => r.state !== 'open').length;
                },
                get filteredMatched() {
                    if (this.panelFilter === 'open') return this.matchedAll.filter(r => r.state === 'open');
                    if (this.panelFilter === 'closed') return this.matchedAll.filter(r => r.state !== 'open');
                    return this.matchedAll;
                }
            }"
        >

        {{-- Detail Header + Executive Cabin Health Gauge (Fitur 1) --}}
        <div class="ach-detail-hero">
            {{-- Left: Registration info & quick badges --}}
            <div class="ach-detail-hero-main">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.4rem;">
                    <button type="button" wire:click="backToList" class="mod-btn-outline" style="padding: 0.32rem 0.75rem; font-size: 0.76rem;">
                        <svg style="width:0.85rem;height:0.85rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M17 10a.75.75 0 01-.75.75H5.612l4.158 3.96a.75.75 0 11-1.04 1.08l-5.5-5.25a.75.75 0 010-1.08l5.5-5.25a.75.75 0 111.04 1.08L5.612 9.25H16.25A.75.75 0 0117 10z" clip-rule="evenodd"/></svg>
                        Daftar Pesawat
                    </button>
                    <span class="ach-sta-chip">{{ $acType }}</span>
                    <span class="ach-sta-chip">{{ $acOperator }}</span>
                    @if($healthData && $hasSurveillance)
                        <span
                            class="ach-status-pill"
                            style="background: {{ $healthData['color'] }}1f; color: {{ $healthData['color'] }}; border: 1px solid {{ $healthData['color'] }}55;"
                        >
                            ACSC Grade {{ $healthData['grade_letter'] }} &bull; {{ $surveillanceScoreText }}
                        </span>
                    @endif
                    @if(! empty($acCondition['aircraft']))
                        @php
                            $acCondPill = $acCondition['aircraft'];
                            $acCondPillColor = match ($acCondPill['grade']) {
                                'A' => '#10b981',
                                'B' => '#0284c7',
                                'C' => '#d97706',
                                default => '#ef4444',
                            };
                        @endphp
                        <span
                            class="ach-status-pill"
                            style="background: {{ $acCondPillColor }}1f; color: {{ $acCondPillColor }}; border: 1px solid {{ $acCondPillColor }}55;"
                        >
                            AC Condition {{ number_format((float) $acCondPill['final_score'], 1) }}% &bull; Grade {{ $acCondPill['grade'] }}
                        </span>
                        @if($acCondPill['vip_ready'])
                            <span class="ach-status-pill ach-status-closed">VIP READY</span>
                        @endif
                    @endif
                </div>

                <div style="display: flex; align-items: baseline; gap: 0.75rem; flex-wrap: wrap;">
                    <h1 class="mod-title" style="margin: 0; font-size: 1.85rem; letter-spacing: -0.02em;">{{ $selectedReg }}</h1>
                    @if(($rotationSnapshot['has_rotation'] ?? false) && ! empty($selectedRotationStatus))
                        @php
                            $dRotMeta = ($selectedRotationStatus['is_non_rotation'] ?? false)
                                ? ['label' => 'NON-ROTASI', 'bg' => 'rgba(100,116,139,0.16)', 'color' => '#64748b', 'border' => 'rgba(100,116,139,0.32)']
                                : \App\Services\Acsc\AcscRotationStatusService::badgeMeta($selectedRotationStatus['status'] ?? 'Aktif');
                        @endphp
                        <span style="display:inline-flex;align-items:center;padding:0.16rem 0.56rem;border-radius:999px;font-size:0.7rem;font-weight:800;background:{{ $dRotMeta['bg'] }};color:{{ $dRotMeta['color'] }};border:1px solid {{ $dRotMeta['border'] }};">
                            {{ $dRotMeta['label'] }}
                        </span>
                    @endif
                    @if(! empty($selectedCountry['label']))
                        <span class="ach-sta-chip" style="font-size:0.68rem;">{{ $selectedCountry['label'] }}</span>
                    @endif
                    <span style="font-size: 0.78rem; font-weight: 700; color: var(--cbm-text-muted);">
                        Aircraft History &bull; {{ $acOperator ?: 'Lion Group' }}
                    </span>
                </div>

                <p class="mod-subtitle" style="margin-top: 0.35rem; font-size: 0.8rem;">
                    Periode: {{ $windowLabel }}
                </p>

                {{-- Period Selector & View Mode Switcher --}}
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.75rem;">
                    <div class="ach-pill-group">
                        @foreach([7 => '7 Hari', 14 => '14 Hari', 30 => '30 Hari', 0 => 'Semua'] as $dVal => $dLabel)
                            <button
                                type="button"
                                wire:click="$set('periodDays', {{ $dVal }})"
                                style="border: none; border-radius: 999px; padding: 0.28rem 0.65rem; font-size: 0.72rem; font-weight: 700; cursor: pointer; transition: all .16s ease; {{ $periodDays === $dVal ? 'background: var(--cbm-primary); color: var(--cbm-primary-text); box-shadow: 0 1px 4px rgba(0,0,0,0.15);' : 'background: transparent; color: var(--cbm-text-muted);' }}"
                            >
                                {{ $dLabel }}
                            </button>
                        @endforeach
                    </div>

                    <div class="ach-pill-group">
                        <button
                            type="button"
                            @click="viewMode = 'all'"
                            :style="{ background: viewMode === 'all' ? 'var(--cbm-blue, #355BF5)' : 'transparent', color: viewMode === 'all' ? '#fff' : 'var(--cbm-text-muted)' }"
                            style="border: none; border-radius: 999px; padding: 0.28rem 0.65rem; font-size: 0.72rem; font-weight: 700; cursor: pointer; transition: all .16s ease;"
                        >
                            Blueprint + Tabel
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'blueprint'"
                            :style="{ background: viewMode === 'blueprint' ? 'var(--cbm-blue, #355BF5)' : 'transparent', color: viewMode === 'blueprint' ? '#fff' : 'var(--cbm-text-muted)' }"
                            style="border: none; border-radius: 999px; padding: 0.28rem 0.65rem; font-size: 0.72rem; font-weight: 700; cursor: pointer; transition: all .16s ease;"
                        >
                            Peta Kabin, Karpet &amp; Eksterior
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'table'"
                            :style="{ background: viewMode === 'table' ? 'var(--cbm-blue, #355BF5)' : 'transparent', color: viewMode === 'table' ? '#fff' : 'var(--cbm-text-muted)' }"
                            style="border: none; border-radius: 999px; padding: 0.28rem 0.65rem; font-size: 0.72rem; font-weight: 700; cursor: pointer; transition: all .16s ease;"
                        >
                            Tabel Log
                        </button>
                    </div>

                    @php
                        $exportParams = array_filter([
                            'reg' => $selectedReg,
                            'days' => $periodDays,
                            'tab' => $activeTab,
                            'mod' => $detailModule,
                            'sta' => $detailStation,
                        ], fn ($v) => $v !== '' && $v !== null);
                    @endphp
                    <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        <a
                            href="{{ route('aircraft.history.export.pdf', $exportParams) }}"
                            target="_blank"
                            class="mod-btn-outline"
                            style="padding: 0.3rem 0.7rem; font-size: 0.72rem; text-decoration: none;"
                            title="Buka tampilan cetak / simpan PDF untuk {{ $selectedReg }}"
                        >
                            Export PDF
                        </a>
                        <a
                            href="{{ route('aircraft.history.export.excel', $exportParams) }}"
                            class="mod-btn-outline"
                            style="padding: 0.3rem 0.7rem; font-size: 0.72rem; text-decoration: none;"
                            title="Unduh ringkasan Excel (.xlsx) untuk {{ $selectedReg }}"
                        >
                            Export Excel
                        </a>
                    </div>
                </div>
            </div>

            {{-- Right: Executive Cabin Health Gauge --}}
            @if($healthData)
                @php
                    $hScore = $hasSurveillance ? (float) $healthData['score'] : 0.0;
                    $hColor = $healthData['color'];
                    $dashArray = 213.6;
                    $dashOffset = $hasSurveillance
                        ? ($dashArray - ($dashArray * min(100, max(0, $hScore)) / 100))
                        : $dashArray;
                    $scoreFontSize = strlen($surveillanceScoreText) > 4 ? '0.9rem' : '1.05rem';
                @endphp
                <div class="ach-health-box">
                    <div style="position: relative; width: 78px; height: 78px; display: flex; align-items: center; justify-content: center;">
                        <svg viewBox="0 0 80 80" style="width: 78px; height: 78px; transform: rotate(-90deg);">
                            <circle cx="40" cy="40" r="34" stroke="var(--cbm-card-border)" stroke-width="7" fill="none" opacity="0.4"/>
                            <circle cx="40" cy="40" r="34" stroke="{{ $hColor }}" stroke-width="7" fill="none"
                                stroke-dasharray="{{ $dashArray }}"
                                stroke-dashoffset="{{ $dashOffset }}"
                                stroke-linecap="round"
                                style="transition: stroke-dashoffset .6s cubic-bezier(.16, 1, .3, 1);"
                            />
                        </svg>
                        <div style="position: absolute; text-align: center; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                            <span style="font-size: {{ $scoreFontSize }}; font-weight: 900; line-height: 1; color: var(--cbm-text);">
                                {{ $surveillanceScoreText }}
                            </span>
                            <span style="font-size: 0.58rem; font-weight: 800; color: {{ $hColor }}; margin-top: 0.15rem; letter-spacing: 0.04em;">
                                {{ $healthData['grade'] }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">
                            Cabin Health Index &bull; AC Surveillance
                        </div>
                        <div style="font-size: 0.88rem; font-weight: 800; color: {{ $hColor }}; margin-top: 0.15rem;">
                            {{ $healthData['status'] }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                            @if($hasSurveillance)
                                {{ $healthData['open_findings'] }} Defect Open ACSC
                                @if(!empty($healthData['last_date']))
                                    &bull; Survei {{ $healthData['last_date'] }}
                                @endif
                            @else
                                Belum ada inspeksi AC Surveillance
                                @if(($healthData['open_ict'] ?? 0) > 0)
                                    &bull; {{ $healthData['open_ict'] }} Temuan ICT Open
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- AC Condition (0-100%) Weekly Evaluation & 6-Pillar Breakdown --}}
        @if(! empty($acCondition['aircraft']))
            @php
                $acCondRow = $acCondition['aircraft'];
                $acCondPeriod = $acCondition['period'];
                $acCondItems = $acCondition['active_items'] ?? [];
                $acCondColor = match ($acCondRow['grade']) {
                    'A' => '#10b981',
                    'B' => '#0284c7',
                    'C' => '#d97706',
                    default => '#ef4444',
                };
                $acCondDash = 213.6;
                $acCondOffset = $acCondDash - ($acCondDash * min(100, max(0, (float) $acCondRow['final_score'])) / 100);
            @endphp
            <div class="mod-panel" style="padding: 1rem 1.15rem; margin-bottom: 1.25rem; border-left: 4px solid {{ $acCondColor }};">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                    {{-- Left: 0-100% Gauge + Grade + Rank + VIP --}}
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="position: relative; width: 76px; height: 76px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                            <svg viewBox="0 0 80 80" style="width: 76px; height: 76px; transform: rotate(-90deg);">
                                <circle cx="40" cy="40" r="34" stroke="var(--cbm-card-border)" stroke-width="7" fill="none" opacity="0.4" />
                                <circle cx="40" cy="40" r="34" stroke="{{ $acCondColor }}" stroke-width="7" fill="none"
                                    stroke-dasharray="{{ $acCondDash }}"
                                    stroke-dashoffset="{{ $acCondOffset }}"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <div style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                <span style="font-size: 0.95rem; font-weight: 900; line-height: 1; color: var(--cbm-text);">
                                    {{ number_format((float) $acCondRow['final_score'], 1) }}%
                                </span>
                                <span style="font-size: 0.56rem; font-weight: 800; color: {{ $acCondColor }}; margin-top: 0.15rem;">
                                    GRADE {{ $acCondRow['grade'] }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">
                                    AC Condition (0&ndash;100%)
                                </span>
                                <span class="ach-status-pill {{ $acCondRow['vip_ready'] ? 'ach-status-closed' : 'ach-status-open' }}" style="font-size: 0.66rem;">
                                    {{ $acCondRow['vip_label'] }}
                                </span>
                                @if($acCondRow['rank'] !== null)
                                    <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 800;">
                                        Rank #{{ $acCondRow['rank'] }}
                                        @if($acCondRow['rank_delta'] !== null && $acCondRow['rank_delta'] !== 0)
                                            ({{ $acCondRow['rank_delta'] > 0 ? '▲'.$acCondRow['rank_delta'] : '▼'.abs($acCondRow['rank_delta']) }})
                                        @endif
                                    </span>
                                @endif
                            </div>
                            <div style="font-size: 0.86rem; font-weight: 800; margin-top: 0.2rem; color: var(--cbm-text);">
                                Base {{ number_format((float) $acCondRow['base_score'], 1) }}%
                                &minus; Penalti {{ number_format((float) $acCondRow['total_penalty'], 1) }}%
                                = <span style="color: {{ $acCondColor }};">{{ number_format((float) $acCondRow['final_score'], 1) }}%</span>
                            </div>
                            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem;">
                                Periode: {{ $acCondPeriod['label'] }}
                                @if(Route::has('modules.inspection.aircraft-condition'))
                                    &bull;
                                    <a href="{{ route('modules.inspection.aircraft-condition') }}" wire:navigate style="color: var(--cbm-blue); font-weight: 700; text-decoration: none;">
                                        Lihat AC Condition &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Right: 6-Pillar Percentage Breakdown --}}
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(112px, 1fr)); gap: 0.45rem; flex: 1; min-width: 280px;">
                        <div style="padding: 0.45rem 0.6rem; border-radius: 0.55rem; border: 1px solid var(--cbm-card-border);">
                            <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">AC Surveillance</div>
                            <div style="font-size: 0.88rem; font-weight: 800;">
                                {{ $acCondRow['acsc_score'] !== null ? number_format((float) $acCondRow['acsc_score'], 1).'%' : '-' }}
                            </div>
                        </div>
                        <div style="padding: 0.45rem 0.6rem; border-radius: 0.55rem; border: 1px solid var(--cbm-card-border);">
                            <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">Self Audit</div>
                            <div style="font-size: 0.88rem; font-weight: 800;">
                                {{ $acCondRow['self_audit_score'] !== null ? number_format((float) $acCondRow['self_audit_score'], 1).'%' : '-' }}
                            </div>
                        </div>
                        <div style="padding: 0.45rem 0.6rem; border-radius: 0.55rem; border: 1px solid var(--cbm-card-border);">
                            <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">NSRDI</div>
                            <div style="font-size: 0.88rem; font-weight: 800;">{{ number_format((float) $acCondRow['nsrdi_score'], 1) }}%</div>
                            <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">
                                {{ $acCondRow['nsrdi']['closed'] }}C / {{ $acCondRow['nsrdi']['open'] }}O / {{ $acCondRow['nsrdi']['overdue'] }}D
                            </div>
                        </div>
                        <div style="padding: 0.45rem 0.6rem; border-radius: 0.55rem; border: 1px solid var(--cbm-card-border);">
                            <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">DMI</div>
                            <div style="font-size: 0.88rem; font-weight: 800;">{{ number_format((float) $acCondRow['dmi_score'], 1) }}%</div>
                            <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">
                                {{ $acCondRow['dmi']['closed'] }}C / {{ $acCondRow['dmi']['open'] }}O / {{ $acCondRow['dmi']['overdue'] }}D
                            </div>
                        </div>
                        <div style="padding: 0.45rem 0.6rem; border-radius: 0.55rem; border: 1px solid var(--cbm-card-border);">
                            <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">CML Defect</div>
                            <div style="font-size: 0.88rem; font-weight: 800;">{{ number_format((float) $acCondRow['cml_score'], 1) }}%</div>
                            <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">
                                {{ $acCondRow['cml']['closed'] }}C / {{ $acCondRow['cml']['open'] }}O
                            </div>
                        </div>
                        <div style="padding: 0.45rem 0.6rem; border-radius: 0.55rem; border: 1px solid var(--cbm-card-border);">
                            <div style="font-size: 0.65rem; font-weight: 700; color: var(--cbm-text-muted);">Inspection Finding</div>
                            <div style="font-size: 0.88rem; font-weight: 800;">{{ number_format((float) $acCondRow['ict_score'], 1) }}%</div>
                            <div style="font-size: 0.64rem; color: var(--cbm-text-muted);">
                                {{ $acCondRow['ict']['closed'] }}C / {{ $acCondRow['ict']['open'] }}O / {{ $acCondRow['ict']['overdue'] }}D
                            </div>
                        </div>
                    </div>
                </div>

                @if(count($acCondItems) > 0)
                    <div style="margin-top: 0.7rem; padding-top: 0.55rem; border-top: 1px solid var(--cbm-card-border); font-size: 0.73rem; color: #f59e0b; font-weight: 700;">
                        {{ count($acCondItems) }} item Open/Overdue (-{{ number_format((float) $acCondRow['total_penalty'], 1) }}% &middot; {{ $acCondRow['overdue_total'] }} overdue)
                    </div>
                @endif
            </div>
        @endif

        {{-- 3 Summary Monitoring Cards --}}
        <div class="cbm-grid-3" style="margin-bottom: 1.25rem;">
            {{-- Card 1: Open Items --}}
            <div wire:click="setDetailTab('open')" role="button" tabindex="0" class="ach-kpi-card {{ $activeTab === 'open' ? 'is-active-open' : '' }}">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: {{ $detailStats['open'] > 0 ? '#d97706' : '#10b981' }};">
                        Open Items
                    </span>
                    <span class="ach-status-pill {{ $detailStats['open'] > 0 ? 'ach-status-open' : 'ach-status-closed' }}">
                        @if($detailStats['open'] > 0)
                            <span class="ach-dot-live"></span> Monitoring
                        @else
                            All Clear
                        @endif
                    </span>
                </div>
                <div style="font-size: 2rem; font-weight: 800; color: {{ $detailStats['open'] > 0 ? '#d97706' : 'var(--cbm-text)' }}; margin-top: 0.35rem; line-height: 1.1;">
                    {{ number_format($detailStats['open']) }}
                    <span style="font-size: 0.82rem; font-weight: 600; color: var(--cbm-text-muted);">Item</span>
                </div>
                <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.45rem;">
                    {{ $detailStats['open_findings'] }} Findings open &bull; {{ max(0, $detailStats['open'] - $detailStats['open_findings']) }} Work Order open
                    @if(($detailStats['open_man_hours'] ?? 0) > 0)
                        &bull; {{ rtrim(rtrim(number_format((float) $detailStats['open_man_hours'], 2, '.', ''), '0'), '.') }} MH
                    @endif
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.45rem;">
                    <button type="button" wire:click.stop="setDetailTab('nsrdi_open')" class="ach-sta-chip ach-sta-filter-chip {{ $activeTab === 'nsrdi_open' ? 'is-active' : '' }}" style="font-size: 0.68rem;">
                        NSRDI Open: {{ $detailStats['nsrdi_open'] ?? 0 }}
                    </button>
                    <button type="button" wire:click.stop="setDetailTab('cml_open')" class="ach-sta-chip ach-sta-filter-chip {{ $activeTab === 'cml_open' ? 'is-active' : '' }}" style="font-size: 0.68rem;">
                        CML Open: {{ $detailStats['cml_open'] ?? 0 }}
                    </button>
                </div>
            </div>

            {{-- Card 2: Closed Items --}}
            <div wire:click="setDetailTab('closed')" role="button" tabindex="0" class="ach-kpi-card {{ $activeTab === 'closed' ? 'is-active-closed' : '' }}">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #10b981;">
                        Closed Items
                    </span>
                    <span style="font-size: 0.7rem; font-weight: 700; color: var(--cbm-text-muted);">
                        {{ $periodDays > 0 ? $periodDays.' Hari Terakhir' : 'Semua Waktu' }}
                    </span>
                </div>
                <div style="font-size: 2rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.35rem; line-height: 1.1;">
                    {{ number_format($detailStats['closed']) }}
                    <span style="font-size: 0.82rem; font-weight: 600; color: var(--cbm-text-muted);">Item</span>
                </div>
                <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.45rem;">
                    {{ $detailStats['closed_findings'] }} Findings closed &bull; {{ max(0, $detailStats['closed'] - $detailStats['closed_findings']) }} Work Order closed
                    @if(($detailStats['closed_man_hours'] ?? 0) > 0)
                        &bull; {{ rtrim(rtrim(number_format((float) $detailStats['closed_man_hours'], 2, '.', ''), '0'), '.') }} MH
                    @endif
                </div>
            </div>

            {{-- Card 3: Total Record & Station --}}
            <div class="ach-kpi-card {{ $activeTab === 'all' ? 'is-active-all' : '' }}">
                <div wire:click="setDetailTab('all')" role="button" tabindex="0" style="cursor: pointer;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-blue);">
                            Total Pengerjaan
                        </span>
                        <span style="font-size: 0.7rem; font-weight: 700; color: var(--cbm-text-muted);">
                            {{ $detailStations->count() }} Station &bull; {{ rtrim(rtrim(number_format((float) ($detailStats['total_man_hours'] ?? 0), 2, '.', ''), '0'), '.') }} MH
                        </span>
                    </div>
                    <div style="font-size: 2rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.35rem; line-height: 1.1;">
                        {{ number_format($detailStats['all']) }}
                        <span style="font-size: 0.82rem; font-weight: 600; color: var(--cbm-text-muted);">Record</span>
                    </div>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.45rem; align-items: center;">
                    @if($detailStations->isNotEmpty())
                        @foreach($detailStations->take(6) as $dSta)
                            <button
                                type="button"
                                wire:click.stop="selectStation('{{ $dSta }}')"
                                class="ach-sta-chip ach-sta-filter-chip {{ $detailStation === $dSta ? 'is-active' : '' }}"
                                title="Klik untuk filter station {{ $dSta }}"
                            >
                                {{ $dSta }}
                            </button>
                        @endforeach
                        @if($detailStations->count() > 6)
                            <span style="font-size: 0.7rem; color: var(--cbm-text-muted); font-weight: 600;">+{{ $detailStations->count() - 6 }}</span>
                        @endif
                        @if($detailStation !== '')
                            <button
                                type="button"
                                wire:click.stop="$set('detailStation', '')"
                                style="font-size: 0.68rem; font-weight: 700; color: #ef4444; background: transparent; border: none; cursor: pointer; text-decoration: underline;"
                            >
                                Reset Station
                            </button>
                        @endif
                    @else
                        <span style="font-size: 0.75rem; color: var(--cbm-text-muted);">Belum ada riwayat pengerjaan</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Station Maintenance Trajectory (Fitur 4) --}}
        @if($stationJourney->isNotEmpty())
            <div class="mod-card" style="margin-bottom: 1.25rem; padding: 0.9rem 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.65rem;">
                    <div style="display: flex; align-items: center; gap: 0.45rem;">
                        <svg style="width: 1rem; height: 1rem; color: var(--cbm-blue);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text);">
                            Station Maintenance Trajectory
                        </span>
                    </div>
                    <span style="font-size: 0.7rem; color: var(--cbm-text-muted);">
                        Klik station untuk memfilter riwayat pengerjaan
                    </span>
                </div>

                <div class="ach-trajectory-track">
                    @foreach($stationJourney as $jIdx => $stNode)
                        @php
                            $isNodeActive = ($detailStation === $stNode['station']);
                        @endphp
                        <button
                            type="button"
                            wire:click="selectStation('{{ $stNode['station'] }}')"
                            class="ach-trajectory-node {{ $isNodeActive ? 'is-active' : '' }} {{ $stNode['has_open'] ? 'has-open' : '' }}"
                            title="Filter station {{ $stNode['station'] }}"
                        >
                            <div class="ach-traj-head">
                                <span class="ach-traj-code">{{ $stNode['station'] }}</span>
                                <span class="ach-traj-date">{{ $stNode['date_display'] }}</span>
                            </div>
                            <div class="ach-traj-body">
                                <span class="ach-traj-status {{ $stNode['has_open'] ? 'is-open' : 'is-closed' }}">
                                    @if($stNode['has_open'])
                                        <span class="ach-dot-live"></span> {{ $stNode['open_count'] }} Defect Open
                                    @else
                                        {{ $stNode['total_items'] }} Selesai
                                    @endif
                                </span>
                            </div>
                            @if(!empty($stNode['technicians']))
                                <div class="ach-traj-tech">
                                    {{ implode(', ', $stNode['technicians']) }}
                                </div>
                            @endif
                        </button>
                        @if(!$loop->last)
                            <div class="ach-traj-connector">
                                <svg style="width: 1rem; height: 1rem;" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ========================================================== --}}
        {{-- DAFTAR DEFECT & RIWAYAT PENGERJAAN                         --}}
        {{-- ========================================================== --}}
        <div x-show="viewMode !== 'blueprint'" x-transition.opacity.duration.150ms>
            @include('livewire.aircraft.partials.detail-timeline')
        </div>

        {{-- ========================================================== --}}
        {{-- FITUR 2: CABIN & EXTERIOR BLUEPRINT (INSTANT 0ms SWITCHER) --}}
        {{-- ========================================================== --}}
        <div wire:key="ach-section-blueprints" x-show="viewMode !== 'table'" x-transition.opacity.duration.150ms>
            {{-- Instant 0ms Interior / Carpet / Exterior Switcher (Zero Server Reload) --}}
            <div style="display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; margin-bottom:.75rem; padding:.55rem .85rem; border-radius:.85rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border);">
                <div style="display:inline-flex; align-items:center; gap:.35rem; flex-wrap:wrap;">
                    <button
                        type="button"
                        @click="blueprintTab = 'both'"
                        :style="{ background: blueprintTab === 'both' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-bg-subtle)', color: blueprintTab === 'both' ? '#fff' : 'var(--cbm-text)', borderColor: blueprintTab === 'both' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-card-border)', fontWeight: blueprintTab === 'both' ? '800' : '700' }"
                        style="padding:.4rem .9rem; border-radius:999px; border:1px solid var(--cbm-card-border); font-size:.76rem; cursor:pointer; transition:all .15s ease;"
                    >
                        Semua Denah
                    </button>
                    <button
                        type="button"
                        @click="blueprintTab = 'interior'"
                        :style="{ background: blueprintTab === 'interior' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-bg-subtle)', color: blueprintTab === 'interior' ? '#fff' : 'var(--cbm-text)', borderColor: blueprintTab === 'interior' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-card-border)', fontWeight: blueprintTab === 'interior' ? '800' : '700' }"
                        style="padding:.4rem .9rem; border-radius:999px; border:1px solid var(--cbm-card-border); font-size:.76rem; cursor:pointer; transition:all .15s ease;"
                    >
                        Denah Kabin (LOPA)
                    </button>
                    <button
                        type="button"
                        @click="blueprintTab = 'carpet'"
                        :style="{ background: blueprintTab === 'carpet' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-bg-subtle)', color: blueprintTab === 'carpet' ? '#fff' : 'var(--cbm-text)', borderColor: blueprintTab === 'carpet' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-card-border)', fontWeight: blueprintTab === 'carpet' ? '800' : '700' }"
                        style="padding:.4rem .9rem; border-radius:999px; border:1px solid var(--cbm-card-border); font-size:.76rem; cursor:pointer; transition:all .15s ease;"
                    >
                        Denah Karpet ({{ count($carpetLayout['panels'] ?? []) }} Panel)
                    </button>
                    <button
                        type="button"
                        @click="blueprintTab = 'exterior'"
                        :style="{ background: blueprintTab === 'exterior' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-bg-subtle)', color: blueprintTab === 'exterior' ? '#fff' : 'var(--cbm-text)', borderColor: blueprintTab === 'exterior' ? 'var(--cbm-blue,#355BF5)' : 'var(--cbm-card-border)', fontWeight: blueprintTab === 'exterior' ? '800' : '700' }"
                        style="padding:.4rem .9rem; border-radius:999px; border:1px solid var(--cbm-card-border); font-size:.76rem; cursor:pointer; transition:all .15s ease;"
                    >
                        Denah Eksterior (360&deg;)
                    </button>
                </div>
                <span style="font-size:.74rem; color:var(--cbm-text-muted);">
                    Klik kursi LOPA, panel karpet, zona kabin, atau area eksterior untuk langsung melihat daftar defect &amp; Part Number tanpa muat ulang.
                </span>
            </div>

            <div x-show="blueprintTab === 'interior' || blueprintTab === 'both'" x-transition.opacity.duration.150ms>
            <div class="ach-blueprint-card">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text);">
                                Denah Kabin &bull; {{ $selectedReg }} ({{ $oemLayout['name'] }})
                            </span>
                            <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 700; background: rgba(53, 91, 245, 0.1); color: var(--cbm-blue);">
                                {{ $oemLayout['lopa_label'] ?? ($oemLayout['oem'] . ' • ' . $oemLayout['category']) }}
                            </span>
                            @if(!empty($oemLayout['lopa_ref']))
                                <span class="ach-status-pill ach-status-closed" style="font-size: 0.64rem;">
                                    Ref: {{ $oemLayout['lopa_ref'] }}
                                </span>
                            @endif
                            @if($detailSeat !== '')
                                <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                                    Filter Kursi: {{ $detailSeat }}
                                </span>
                            @elseif($detailZone !== '')
                                <span class="ach-sta-chip" style="background: var(--cbm-blue); color: #fff;">
                                    Filter Zona: {{ strtoupper($detailZone) }}
                                </span>
                            @endif
                        </div>
                        <p style="font-size: 0.72rem; color: var(--cbm-text-muted); margin: 0.2rem 0 0;">
                            Acuan LOPA {{ $oemLayout['airline'] ?? 'Lion Air Group' }} ({{ $oemLayout['name'] }}). Geser kanan/kiri pada denah untuk menelusuri kabin, lalu klik zona atau nomor kursi untuk memfilter temuan.
                        </p>
                    </div>

                    {{-- Legend --}}
                    <div style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.68rem; color: var(--cbm-text-muted); flex-wrap: wrap;">
                        <span style="display: inline-flex; align-items: center; gap: 0.3rem;">
                            <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); display: inline-block;"></span>
                            Normal
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #d97706;">
                            <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid #f59e0b; background: rgba(245, 158, 11, 0.25); display: inline-block;"></span>
                            Defect Open
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 0.3rem; color: #10b981;">
                            <span style="width: 10px; height: 10px; border-radius: 2px; border: 1px solid rgba(16, 185, 129, 0.6); background: rgba(16, 185, 129, 0.15); display: inline-block;"></span>
                            Closed
                        </span>
                    </div>
                </div>

                {{-- Standar Blueprint OEM: Terkunci sesuai Tipe Pesawat Database (Fallback manual hanya jika tipe DB belum tercatat) --}}
                @if(! ($hasKnownDbType ?? false))
                    <div style="margin-top: 0.75rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; padding: 0.45rem 0.65rem; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border); border-radius: 0.65rem;">
                        <span style="font-size: 0.68rem; font-weight: 800; color: var(--cbm-text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-right: 0.2rem;">
                            Pilih Layout (Tipe DB Belum Tercatat):
                        </span>
                        <button
                            type="button"
                            wire:click="setLayoutOverride('')"
                            class="ach-layout-pill {{ $layoutOverride === '' ? 'is-active' : '' }}"
                            title="Gunakan default Boeing 737-800"
                        >
                            Auto ({{ $oemLayout['name'] }})
                        </button>
                        <button
                            type="button"
                            wire:click="setLayoutOverride('B738')"
                            class="ach-layout-pill {{ $layoutOverride === 'B738' ? 'is-active' : '' }}"
                            title="Boeing 737-800 / MAX 8 LOPA (180/189 Pax • Single-Aisle)"
                        >
                            Boeing 737-800
                        </button>
                        <button
                            type="button"
                            wire:click="setLayoutOverride('B739')"
                            class="ach-layout-pill {{ $layoutOverride === 'B739' ? 'is-active' : '' }}"
                            title="Boeing 737-900ER / MAX 9 LOPA (215 Pax • Mid-Cabin Exit Door)"
                        >
                            Boeing 737-900ER
                        </button>
                        <button
                            type="button"
                            wire:click="setLayoutOverride('A320')"
                            class="ach-layout-pill {{ $layoutOverride === 'A320' ? 'is-active' : '' }}"
                            title="Airbus A320-200 / neo LOPA (180 Pax • SpaceFlex)"
                        >
                            Airbus A320
                        </button>
                        <button
                            type="button"
                            wire:click="setLayoutOverride('A330')"
                            class="ach-layout-pill {{ $layoutOverride === 'A330' ? 'is-active' : '' }}"
                            title="Airbus A330-300 / 900neo Widebody LOPA (Twin-Aisle 3-3-3 • 440 Pax)"
                        >
                            Airbus A330neo (Widebody)
                        </button>
                        <button
                            type="button"
                            wire:click="setLayoutOverride('ATR72')"
                            class="ach-layout-pill {{ $layoutOverride === 'ATR72' ? 'is-active' : '' }}"
                            title="ATR 72-500 / 600 Turboprop LOPA (72 Pax 2-2 • FWD Cargo & Rear Boarding)"
                        >
                            ATR 72-600
                        </button>
                    </div>
                @else
                    <div style="margin-top: 0.7rem; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; padding: 0.42rem 0.7rem; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border); border-radius: 0.65rem;">
                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                            <span style="font-size: 0.66rem; font-weight: 800; color: var(--cbm-text-muted); text-transform: uppercase; letter-spacing: 0.05em;">
                                Layout Sesuai Database:
                            </span>
                            <span class="ach-sta-chip" style="font-size: 0.68rem; font-weight: 800; background: var(--cbm-blue); color: #fff; border-color: var(--cbm-blue);">
                                {{ $acType }}
                            </span>
                            <span style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-text);">
                                {{ $oemLayout['name'] }} &bull; {{ $oemLayout['airline'] ?? $acOperator }}
                            </span>
                        </div>
                        <span style="font-size: 0.67rem; font-weight: 700; color: var(--cbm-text-muted);">
                            Orientasi Tampak Atas (Hidung Kiri): Atas = RH / Starboard &bull; Bawah = LH / Port
                        </span>
                    </div>
                @endif

                {{-- Dynamic Zone Quick Buttons --}}
                <div class="ach-blueprint-zones" style="margin-top: 0.65rem;">
                    <button
                        type="button"
                        @click="clearPicked()"
                        class="ach-zone-btn {{ ($detailZone === '' && $detailSeat === '') ? 'is-active' : '' }}"
                    >
                        Semua Kabin
                    </button>
                    @foreach($oemLayout['zones'] as $zKey => $zName)
                        <button
                            type="button"
                            @click="pickZone('{{ $zKey }}', @js($zName))" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === '{{ $zKey }}' }"
                            class="ach-zone-btn {{ $detailZone === $zKey ? 'is-active' : '' }}"
                        >
                            {{ $zName }}
                            @if(($cabinZoneStats[$zKey]['open'] ?? 0) > 0)
                                <span class="ach-z-badge">{{ $cabinZoneStats[$zKey]['open'] }}</span>
                            @endif
                        </button>
                    @endforeach
                    @if($detailZone !== '' || $detailSeat !== '')
                        <button
                            type="button"
                            @click="clearPicked()"
                            style="font-size: 0.72rem; font-weight: 700; color: #ef4444; background: transparent; border: none; cursor: pointer; text-decoration: underline; margin-left: 0.35rem;"
                        >
                            Reset Filter Denah
                        </button>
                    @endif
                </div>

                {{-- Fuselage Blueprint Seating Grid (Aircraft Body LOPA — Drag Left/Right Supported) --}}
                <div
                    class="ach-fuselage-wrapper"
                    style="cursor: grab;"
                    x-data="{ dragging: false, moved: false, startX: 0, startScroll: 0 }"
                    @mousedown="if ($event.button === 0) { dragging = true; moved = false; startX = $event.pageX - $el.offsetLeft; startScroll = $el.scrollLeft; $el.style.cursor = 'grabbing'; }"
                    @mousemove="if (dragging) { const x = $event.pageX - $el.offsetLeft; const dx = x - startX; if (Math.abs(dx) > 6) { moved = true; $el.scrollLeft = startScroll - dx; } }"
                    @mouseup="dragging = false; $el.style.cursor = 'grab';"
                    @mouseleave="dragging = false; $el.style.cursor = 'grab';"
                    @click.capture="if (moved) { $event.stopPropagation(); $event.preventDefault(); moved = false; }"
                >
                    <div class="ach-airplane-frame">
                        {{-- Starboard Wing Contour (Sayap Kanan — TOP when nose faces LEFT) --}}
                        <div class="ach-wing-root ach-wing-root-starboard" style="left: 38%; width: 220px;" title="Sayap Kanan (Starboard Wing / RH) • Overwing Exit Area">
                            <span>SAYAP KANAN &bull; STARBOARD WING (RH)</span>
                        </div>
                        {{-- Port Wing Contour (Sayap Kiri — BOTTOM when nose faces LEFT) --}}
                        <div class="ach-wing-root ach-wing-root-port" style="left: 38%; width: 220px;" title="Sayap Kiri (Port Wing / LH) • Overwing Exit Area">
                            <span>SAYAP KIRI &bull; PORT WING (LH)</span>
                        </div>
                        {{-- Tail Horizontal Stabilizers (Sayap Ekor: RH on TOP, LH on BOTTOM) --}}
                        <div class="ach-tail-stab ach-tail-stab-starboard" title="Horizontal Stabilizer RH">STAB RH</div>
                        <div class="ach-tail-stab ach-tail-stab-port" title="Horizontal Stabilizer LH">STAB LH</div>

                        {{-- Top Track: Window Light RH (Starboard Side — TOP when nose faces LEFT) --}}
                        <div
                            @click="pickZone('window_light_rh', 'Window Light RH (Starboard)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'window_light_rh' }"
                            class="ach-window-strip {{ $detailZone === 'window_light_rh' ? 'is-active' : '' }} {{ ($cabinComponentMap['window_light_rh']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                            title="Window Light RH (Starboard Side) — Klik untuk filter riwayat lampu jendela kanan"
                        >
                            <div class="ach-light-label">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/><circle cx="12" cy="12" r="4"/></svg>
                                <span>WINDOW LIGHT RH (STARBOARD) &bull; {{ $oemLayout['name'] }}</span>
                            </div>
                            <div class="ach-window-dots">
                                @for($i = 1; $i <= $oemLayout['max_row']; $i++)
                                    <span class="ach-wdot" title="Window Light RH Row {{ $i }}"></span>
                                @endfor
                            </div>
                            @if(($cabinComponentMap['window_light_rh']['open'] ?? 0) > 0)
                                <span class="ach-z-badge" style="background: rgba(245, 158, 11, 0.25); color: #d97706; font-weight: 800; font-size: 0.65rem;">
                                    {{ $cabinComponentMap['window_light_rh']['open'] }} Open
                                </span>
                            @else
                                <span class="ach-light-status">OK</span>
                            @endif
                        </div>

                        {{-- Main Fuselage Body (Aerodynamic Aircraft Shell) --}}
                        <div class="ach-fuselage">
                            {{-- Cockpit / Nose Cone (Facing LEFT: F/O sits RH Top, CAPT sits LH Bottom) --}}
                            <div
                                @click="pickZone('cockpit', 'Cockpit & Flight Deck')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'cockpit' }"
                                class="ach-cockpit-nose {{ $detailZone === 'cockpit' ? 'is-active' : '' }}"
                                title="Cockpit & Flight Deck (Flight Controls, Windshield & Cockpit Door)"
                            >
                                <span style="font-size: 0.5rem; font-weight: 800; color: var(--cbm-text-muted);">F/O (RH)</span>
                                <svg style="width: 2.2rem; height: 1.6rem; color: var(--cbm-blue); filter: drop-shadow(0 2px 4px rgba(0,0,0,0.12));" viewBox="0 0 48 32" fill="none">
                                    <path d="M4 16 L18 6 L32 6 L44 16 L32 26 L18 26 Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="rgba(59, 130, 246, 0.15)"/>
                                    <line x1="25" y1="6" x2="25" y2="26" stroke="currentColor" stroke-width="1.5"/>
                                    <line x1="12" y1="11" x2="18" y2="21" stroke="currentColor" stroke-width="1.5"/>
                                    <line x1="38" y1="11" x2="32" y2="21" stroke="currentColor" stroke-width="1.5"/>
                                </svg>
                                <span style="font-size: 0.62rem; font-weight: 900; letter-spacing: 0.06em; color: var(--cbm-text);">
                                    COCKPIT
                                </span>
                                <span style="font-size: 0.5rem; font-weight: 800; color: var(--cbm-text-muted);">CAPT (LH)</span>
                                @if(($cabinZoneStats['cockpit']['open'] ?? 0) > 0)
                                    <span class="ach-dot-live" style="background: #ef4444; width: 8px; height: 8px;"></span>
                                @endif
                            </div>

                            {{-- ======================================================== --}}
                            {{-- CASE A: ATR 72 REGIONAL TURBOPROP (2-2 • FWD CARGO)      --}}
                            {{-- ======================================================== --}}
                            @if($oemLayout['family'] === 'ATR72')
                                {{-- ATR Forward Cargo Compartment & Propeller Clearance (RH Top / LH Bottom) --}}
                                <div
                                    @click="pickZone('fwd_cargo', 'FWD Cargo & Propeller')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fwd_cargo' }"
                                    class="ach-cargo-box {{ $detailZone === 'fwd_cargo' ? 'is-active' : '' }} {{ ($cabinZoneStats['fwd_cargo']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                    title="Forward Cargo Compartment & Propeller Safety Plane"
                                >
                                    <div style="font-size: 0.5rem; color: var(--cbm-text-muted); text-align: center;">SERVICE DOOR (RH)</div>
                                    <div class="ach-prop-line">PROP ZONE</div>
                                    <span style="font-size: 0.6rem; font-weight: 900; color: var(--cbm-text); text-align: center;">CARGO HOLD</span>
                                    <div style="font-size: 0.5rem; color: var(--cbm-text-muted); text-align: center;">CARGO DOOR (LH)</div>
                                </div>

                                {{-- ATR 72 Passenger Rows (72Y: 18 Rows 2-2 — Top=RH F,D | Aisle | Bottom=LH C,A) --}}
                                <div class="ach-seats-grid">
                                    @for($row = 1; $row <= $oemLayout['max_row']; $row++)
                                        @continue(in_array($row, $oemLayout['skip_rows'] ?? [], true))
                                        @if(in_array($row, $oemLayout['exit_rows'], true))
                                            <div class="ach-exit-divider" title="Emergency Exit Hatch Row {{ $row }}">EXIT</div>
                                        @endif

                                        <div class="ach-seat-col-group" style="padding: 0 1px;">
                                            {{-- Starboard (Top / RH): F (window), D (aisle) --}}
                                            @foreach(array_reverse($oemLayout['right_cols']) as $col)
                                                @php
                                                    $sId = sprintf('%02d%s', $row, $col);
                                                    $sData = $cabinSeatMap[$sId] ?? null;
                                                    $hasOpen = $sData && $sData['open'] > 0;
                                                    $hasClosed = $sData && $sData['closed'] > 0;
                                                    $isSelected = ($detailSeat === $sId);
                                                    $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                    $tooltip = 'ATR ' . $sId . ' (RH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                @endphp
                                                <button
                                                    type="button"
                                                    @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                    class="ach-seat-btn {{ $seatClass }}"
                                                    title="{{ $tooltip }}"
                                                >
                                                    {{ $col }}
                                                    @if($hasOpen)
                                                        <span class="ach-seat-pulse"></span>
                                                    @endif
                                                </button>
                                            @endforeach

                                            {{-- Central Aisle --}}
                                            <div
                                                @click="pickZone('ceiling_light', 'Ceiling Light & Aisle')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'ceiling_light' }"
                                                class="ach-aisle-label"
                                                title="Row {{ $row }} • Central Aisle"
                                                style="cursor: pointer;"
                                            >
                                                {{ $row }}
                                            </div>

                                            {{-- Port (Bottom / LH): C (aisle), A (window) --}}
                                            @foreach(array_reverse($oemLayout['left_cols']) as $col)
                                                @php
                                                    $sId = sprintf('%02d%s', $row, $col);
                                                    $sData = $cabinSeatMap[$sId] ?? null;
                                                    $hasOpen = $sData && $sData['open'] > 0;
                                                    $hasClosed = $sData && $sData['closed'] > 0;
                                                    $isSelected = ($detailSeat === $sId);
                                                    $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                    $tooltip = 'ATR ' . $sId . ' (LH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                @endphp
                                                <button
                                                    type="button"
                                                    @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                    class="ach-seat-btn {{ $seatClass }}"
                                                    title="{{ $tooltip }}"
                                                >
                                                    {{ $col }}
                                                    @if($hasOpen)
                                                        <span class="ach-seat-pulse"></span>
                                                    @endif
                                                </button>
                                            @endforeach
                                        </div>
                                    @endfor
                                </div>

                                {{-- ATR 72 AFT Passenger Boarding & Single Lavatory (RH Top / LH Bottom) --}}
                                <div class="ach-aft-vestibule" style="width: 102px; border-left: 1px dashed var(--cbm-card-border);">
                                    {{-- Starboard Side (Top / RH): Galley Buffet + FA 1 / POB / FAK --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div
                                            @click="pickZone('aft_galley', 'AFT Galley Buffet')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'aft_galley' }"
                                            class="ach-comp-box {{ $detailZone === 'aft_galley' ? 'is-active' : '' }}"
                                            title="AFT Galley Buffet (RH)"
                                        >
                                            GALLEY BUFFET
                                        </div>
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;">FA 1</div>
                                            <div @click="pickZone('pob', 'POB')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'pob' }" class="ach-equip-badge" style="font-size: 0.52rem;">POB</div>
                                            <div @click="pickZone('fak', 'FAK')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fak' }" class="ach-equip-badge" style="font-size: 0.52rem;">FAK</div>
                                        </div>
                                    </div>
                                    {{-- Port Side (Bottom / LH): AFT Lavatory + Main Boarding Door LH --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div
                                            @click="pickZone('aft_lav', 'AFT Lavatory (LH)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'aft_lav' }"
                                            class="ach-comp-box {{ $detailZone === 'aft_lav' ? 'is-active' : '' }} {{ ($cabinZoneStats['aft_lav']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                            title="AFT Lavatory (LH Port)"
                                        >
                                            AFT LAV (LH)
                                        </div>
                                        <div
                                            @click="pickZone('entry_light_aft', 'Main Boarding Door LH')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_aft' }"
                                            class="ach-door-node {{ $detailZone === 'entry_light_aft' ? 'is-active' : '' }}"
                                            title="Main Boarding Door (LH) with integrated stairs"
                                        >
                                            PAX DOOR LH
                                        </div>
                                    </div>
                                </div>

                                {{-- ATR 72 Tail Cone --}}
                                <div class="ach-tail-cone" title="Tail Cone & Empennage">
                                    <span style="font-size: 0.52rem; font-weight: 900; letter-spacing: 0.05em; color: var(--cbm-text-muted); text-align: center;">
                                        TAIL CONE
                                    </span>
                                </div>

                            {{-- ======================================================== --}}
                            {{-- CASE B: AIRBUS A330 / A330neo WIDEBODY (3-3-3 TWIN AISLE)--}}
                            {{-- ======================================================== --}}
                            @elseif($oemLayout['family'] === 'A330')
                                {{-- FWD Section (Nose LEFT -> Top=RH Starboard, Bottom=LH Port) --}}
                                <div class="ach-fwd-vestibule" style="width: 108px;">
                                    {{-- Starboard Side (Top / RH): Service Door 1R, LAV 1B (RH), FA 2 + FAK --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div @click="pickZone('entry_light_fwd', 'Service Door 1R')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_fwd' }" class="ach-door-node {{ $detailZone === 'entry_light_fwd' ? 'is-active' : '' }}" title="Service Door 1R">DOOR 1R</div>
                                        <div @click="pickZone('fwd_lav', 'Forward Lavatory 1B (RH)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fwd_lav' }" class="ach-comp-box {{ $detailZone === 'fwd_lav' ? 'is-active' : '' }}" title="Forward Lavatory 1B (RH)">LAV 1B (RH)</div>
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;">FA 2</div>
                                            <div @click="pickZone('fak', 'FAK')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fak' }" class="ach-equip-badge" style="font-size: 0.52rem;">FAK</div>
                                        </div>
                                    </div>
                                    <div @click="pickZone('fwd_galley', 'Forward Galley G1')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fwd_galley' }" class="ach-comp-box {{ $detailZone === 'fwd_galley' ? 'is-active' : '' }}" title="Forward Galley G1">G1 GALLEY</div>
                                    {{-- Port Side (Bottom / LH): FA 1 + POB, LAV 1A (LH), Entry Door 1L --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;">FA 1</div>
                                            <div @click="pickZone('pob', 'POB')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'pob' }" class="ach-equip-badge" style="font-size: 0.52rem;">POB</div>
                                        </div>
                                        <div @click="pickZone('fwd_lav', 'Forward Lavatory 1A (LH)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fwd_lav' }" class="ach-comp-box {{ $detailZone === 'fwd_lav' ? 'is-active' : '' }}" title="Forward Lavatory 1A (LH)">LAV 1A (LH)</div>
                                        <div @click="pickZone('entry_light_fwd', 'Entry Door 1L')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_fwd' }" class="ach-door-node {{ $detailZone === 'entry_light_fwd' ? 'is-active' : '' }}" title="Entry Door 1L">DOOR 1L</div>
                                    </div>
                                </div>

                                {{-- Forward Curtain Divider (TIRAI FWD) --}}
                                <div
                                    @click="pickZone('curtain_fwd', 'Tirai Pembatas Depan')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'curtain_fwd' }"
                                    class="ach-curtain-divider {{ $detailZone === 'curtain_fwd' ? 'is-active' : '' }} {{ ($cabinComponentMap['curtain_fwd']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                    title="Tirai Pembatas Depan (Forward Curtain)"
                                >
                                    <div class="ach-curtain-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16M20 4v16M4 4c4 2 8-2 12 0s4-2 4-2v16s-2 2-4 2-8-2-12 0z"/></svg>
                                    </div>
                                    <span class="ach-curtain-text">TIRAI FWD</span>
                                </div>

                                {{-- A330 Passenger Seating Grid with 2 Aisles (Top=RH J,H,G | Center F,E,D | Bottom=LH C,B,A) --}}
                                @php $missingSeatSet = array_flip($oemLayout['missing_seats'] ?? []); @endphp
                                <div class="ach-seats-grid">
                                    @if(!empty($oemLayout['has_business']) && ($oemLayout['business_rows'] ?? 0) > 0)
                                        @for($row = 1; $row <= $oemLayout['business_rows']; $row++)
                                            <div class="ach-seat-col-group" style="padding: 0 2px;">
                                                {{-- Business Starboard (Top / RH): J, G --}}
                                                @foreach(array_reverse($oemLayout['business_right_cols'] ?? ['G', 'J']) as $col)
                                                    @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                    @if(isset($missingSeatSet[$sId]))
                                                        <span style="width: 32px; height: 28px; display: inline-block; opacity: 0.15; border: 1px dashed var(--cbm-card-border); border-radius: 0.4rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                    @else
                                                        @php
                                                            $sData = $cabinSeatMap[$sId] ?? null;
                                                            $hasOpen = $sData && $sData['open'] > 0;
                                                            $hasClosed = $sData && $sData['closed'] > 0;
                                                            $isSelected = ($detailSeat === $sId);
                                                            $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        @endphp
                                                        <button type="button" @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }" class="ach-seat-btn ach-business-seat {{ $seatClass }}" title="A330 Business {{ $sId }} (RH)">{{ $col }}@if($hasOpen)<span class="ach-seat-pulse"></span>@endif</button>
                                                    @endif
                                                @endforeach
                                                <div @click="pickZone('ceiling_light', 'Ceiling Light')" class="ach-aisle-label" style="cursor: pointer; font-size: 0.56rem;">{{ $row }}</div>
                                                {{-- Business Center: F, D --}}
                                                @foreach(array_reverse($oemLayout['business_center_cols'] ?? ['D', 'F']) as $col)
                                                    @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                    @if(isset($missingSeatSet[$sId]))
                                                        <span style="width: 32px; height: 28px; display: inline-block; opacity: 0.15; border: 1px dashed var(--cbm-card-border); border-radius: 0.4rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                    @else
                                                        @php
                                                            $sData = $cabinSeatMap[$sId] ?? null;
                                                            $hasOpen = $sData && $sData['open'] > 0;
                                                            $hasClosed = $sData && $sData['closed'] > 0;
                                                            $isSelected = ($detailSeat === $sId);
                                                            $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        @endphp
                                                        <button type="button" @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }" class="ach-seat-btn ach-business-seat {{ $seatClass }}" title="A330 Business {{ $sId }} (Center)">{{ $col }}@if($hasOpen)<span class="ach-seat-pulse"></span>@endif</button>
                                                    @endif
                                                @endforeach
                                                <div @click="pickZone('ceiling_light', 'Ceiling Light')" class="ach-aisle-label" style="cursor: pointer; font-size: 0.56rem;">{{ $row }}</div>
                                                {{-- Business Port (Bottom / LH): C, A --}}
                                                @foreach(array_reverse($oemLayout['business_left_cols'] ?? ['A', 'C']) as $col)
                                                    @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                    @if(isset($missingSeatSet[$sId]))
                                                        <span style="width: 32px; height: 28px; display: inline-block; opacity: 0.15; border: 1px dashed var(--cbm-card-border); border-radius: 0.4rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                    @else
                                                        @php
                                                            $sData = $cabinSeatMap[$sId] ?? null;
                                                            $hasOpen = $sData && $sData['open'] > 0;
                                                            $hasClosed = $sData && $sData['closed'] > 0;
                                                            $isSelected = ($detailSeat === $sId);
                                                            $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        @endphp
                                                        <button type="button" @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }" class="ach-seat-btn ach-business-seat {{ $seatClass }}" title="A330 Business {{ $sId }} (LH)">{{ $col }}@if($hasOpen)<span class="ach-seat-pulse"></span>@endif</button>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endfor
                                        <div @click="pickZone('curtain_divider', 'Class Divider')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'curtain_divider' }" class="ach-curtain-divider {{ $detailZone === 'curtain_divider' ? 'is-active' : '' }}" title="Class Divider Business / Economy">
                                            <span class="ach-curtain-text">DIVIDER</span>
                                        </div>
                                    @endif

                                    @php
                                        $a330EcoStart = $oemLayout['economy_start_row'] ?? 1;
                                        $a330Door2 = $oemLayout['exit_rows'][0] ?? 15;
                                        $a330Door3 = $oemLayout['exit_rows'][1] ?? 31;
                                    @endphp
                                    @for($row = $a330EcoStart; $row <= $oemLayout['max_row']; $row++)
                                        @continue(in_array($row, $oemLayout['skip_rows'] ?? [], true))
                                        {{-- Doors 2R/2L & Mid Lavatories (Top=RH, Bottom=LH) --}}
                                        @if($row === $a330Door2)
                                            <div class="ach-mid-service-block" title="Mid-Cabin Service Doors 2R/2L & Lavatories">
                                                <span class="ach-mid-exit-tag">DOOR 2R</span>
                                                <div @click="pickZone('mid_lav', 'Mid Lavatories 2C/D')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'mid_lav' }" class="ach-comp-box" style="font-size: 0.52rem;">LAV 2C/D</div>
                                                <div class="ach-exit-divider" style="padding: 2px 4px;">EXIT 2</div>
                                                <div @click="pickZone('mid_lav', 'Mid Lavatories 2A/B')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'mid_lav' }" class="ach-comp-box" style="font-size: 0.52rem;">LAV 2A/B</div>
                                                <span class="ach-mid-exit-tag">DOOR 2L</span>
                                            </div>
                                        @endif

                                        {{-- Doors 3R/3L & Mid Lavatories (Top=RH, Bottom=LH) --}}
                                        @if($row === $a330Door3)
                                            <div class="ach-mid-service-block" title="Mid-Cabin Service Doors 3R/3L & Lavatories">
                                                <span class="ach-mid-exit-tag">DOOR 3R</span>
                                                <div @click="pickZone('mid_lav', 'Mid Lavatories 3C/D')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'mid_lav' }" class="ach-comp-box" style="font-size: 0.52rem;">LAV 3C/D</div>
                                                <div class="ach-exit-divider" style="padding: 2px 4px;">EXIT 3</div>
                                                <div @click="pickZone('mid_lav', 'Mid Lavatories 3A/B')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'mid_lav' }" class="ach-comp-box" style="font-size: 0.52rem;">LAV 3A/B</div>
                                                <span class="ach-mid-exit-tag">DOOR 3L</span>
                                            </div>
                                        @endif

                                        <div class="ach-seat-col-group" style="padding: 0 1px;">
                                            {{-- Starboard Block (Top / RH): Seats J, H, G --}}
                                            @foreach(array_reverse($oemLayout['right_cols']) as $col)
                                                @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                @if(isset($missingSeatSet[$sId]))
                                                    <span style="width: 26px; height: 24px; display: inline-block; opacity: 0.15; border: 1px dashed var(--cbm-card-border); border-radius: 0.3rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                @else
                                                    @php
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = 'A330 ' . $sId . ' (RH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach

                                            {{-- Aisle 2 (RH) --}}
                                            <div
                                                @click="pickZone('ceiling_light', 'Ceiling Light')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'ceiling_light' }"
                                                class="ach-aisle-label"
                                                title="Row {{ $row }} • Aisle RH"
                                                style="cursor: pointer; font-size: 0.56rem;"
                                            >
                                                {{ $row }}
                                            </div>

                                            {{-- Center Block: Seats F, E, D (RH -> LH) --}}
                                            @foreach(array_reverse($oemLayout['center_cols']) as $col)
                                                @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                @if(isset($missingSeatSet[$sId]))
                                                    <span style="width: 26px; height: 24px; display: inline-block; opacity: 0.15; border: 1px dashed var(--cbm-card-border); border-radius: 0.3rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                @else
                                                    @php
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = 'A330 ' . $sId . ' (Center)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach

                                            {{-- Aisle 1 (LH) --}}
                                            <div
                                                @click="pickZone('ceiling_light', 'Ceiling Light')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'ceiling_light' }"
                                                class="ach-aisle-label"
                                                title="Row {{ $row }} • Aisle LH"
                                                style="cursor: pointer; font-size: 0.56rem;"
                                            >
                                                {{ $row }}
                                            </div>

                                            {{-- Port Block (Bottom / LH): Seats C, B, A --}}
                                            @foreach(array_reverse($oemLayout['left_cols']) as $col)
                                                @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                @if(isset($missingSeatSet[$sId]))
                                                    <span style="width: 26px; height: 24px; display: inline-block; opacity: 0.15; border: 1px dashed var(--cbm-card-border); border-radius: 0.3rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                @else
                                                    @php
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = 'A330 ' . $sId . ' (LH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endfor
                                </div>

                                {{-- A330 AFT Lavatories (RH Top & LH Bottom behind last seats) --}}
                                <div class="ach-aft-lav-col">
                                    <div @click="pickZone('aft_lav', 'AFT Lavatory 4B (RH)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'aft_lav' }" class="ach-comp-box {{ $detailZone === 'aft_lav' ? 'is-active' : '' }}" title="AFT Lavatory 4B (RH)">LAV 4B (RH)</div>
                                    <div @click="pickZone('aft_lav', 'AFT Lavatory 4A (LH)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'aft_lav' }" class="ach-comp-box {{ $detailZone === 'aft_lav' ? 'is-active' : '' }}" title="AFT Lavatory 4A (LH)">LAV 4A (LH)</div>
                                </div>

                                {{-- Aft Curtain Divider (TIRAI AFT) --}}
                                <div
                                    @click="pickZone('curtain_aft', 'Tirai Pembatas Belakang')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'curtain_aft' }"
                                    class="ach-curtain-divider {{ $detailZone === 'curtain_aft' ? 'is-active' : '' }} {{ ($cabinComponentMap['curtain_aft']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                    title="Tirai Pembatas Belakang (Aft Curtain)"
                                >
                                    <div class="ach-curtain-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16M20 4v16M4 4c4 2 8-2 12 0s4-2 4-2v16s-2 2-4 2-8-2-12 0z"/></svg>
                                    </div>
                                    <span class="ach-curtain-text">TIRAI AFT</span>
                                </div>

                                {{-- A330 AFT Doors 4R/4L & Jumpseats (RH Top / LH Bottom) --}}
                                <div class="ach-aft-vestibule">
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div @click="pickZone('entry_light_aft', 'Door 4R')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_aft' }" class="ach-door-node {{ $detailZone === 'entry_light_aft' ? 'is-active' : '' }}" title="Door 4R">DOOR 4R</div>
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;">FA 4</div>
                                            <div @click="pickZone('fak', 'FAK')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fak' }" class="ach-equip-badge" style="font-size: 0.52rem;">FAK</div>
                                        </div>
                                    </div>
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;">FA 3</div>
                                            <div @click="pickZone('pob', 'POB')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'pob' }" class="ach-equip-badge" style="font-size: 0.52rem;">POB</div>
                                        </div>
                                        <div @click="pickZone('entry_light_aft', 'Door 4L')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_aft' }" class="ach-door-node {{ $detailZone === 'entry_light_aft' ? 'is-active' : '' }}" title="Door 4L">DOOR 4L</div>
                                    </div>
                                </div>

                                {{-- A330 AFT Galley Complex --}}
                                <div class="ach-aft-galley-complex">
                                    <div @click="pickZone('aft_galley')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'aft_galley' }" class="ach-comp-box {{ $detailZone === 'aft_galley' ? 'is-active' : '' }}" style="height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center;" title="AFT Complex Galley G3/G4">
                                        <span style="font-weight: 900; font-size: 0.66rem;">G3/G4</span>
                                        <span style="font-size: 0.52rem; color: var(--cbm-text-muted);">GALLEY</span>
                                    </div>
                                </div>

                                {{-- A330 Tail Cone & APU --}}
                                <div class="ach-tail-cone" title="Tail Cone & APU">
                                    <span style="font-size: 0.52rem; font-weight: 900; letter-spacing: 0.05em; color: var(--cbm-text-muted); text-align: center;">APU CONE</span>
                                </div>

                            {{-- ======================================================== --}}
                            {{-- CASE C: SINGLE-AISLE NARROWBODY (B738, B739ER, A320)     --}}
                            {{-- ======================================================== --}}
                            @else
                                {{-- Forward Service Section (Nose LEFT -> Top=RH Starboard, Bottom=LH Port) --}}
                                <div class="ach-fwd-vestibule">
                                    {{-- Starboard Side (Top / RH): Service Door 1R, Galley G1, FA 2 Jumpseat + FAK --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div
                                            @click="pickZone('entry_light_fwd', 'Service Door 1R')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_fwd' }"
                                            class="ach-door-node {{ $detailZone === 'entry_light_fwd' ? 'is-active' : '' }}"
                                            title="Service Door 1R (Catering & Service Door)"
                                        >
                                            DOOR 1R
                                        </div>
                                        <div
                                            @click="pickZone('fwd_galley', 'Forward Galley G1')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fwd_galley' }"
                                            class="ach-comp-box {{ $detailZone === 'fwd_galley' ? 'is-active' : '' }} {{ ($cabinZoneStats['fwd_galley']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                            title="Forward Galley 1 (Starboard RH)"
                                        >
                                            G1 GALLEY
                                        </div>
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="Flight Attendant 2 Jumpseat">FA 2</div>
                                            <div @click="pickZone('fak', 'First Aid Kit')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fak' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="First Aid Kit">FAK</div>
                                        </div>
                                    </div>

                                    {{-- Port Side (Bottom / LH): FA 1 Jumpseat + POB, Lavatory A/F (LH), Entry Door 1L --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="Flight Attendant 1 Jumpseat">FA 1</div>
                                            <div @click="pickZone('pob', 'Portable Oxygen Bottle')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'pob' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="Portable Oxygen Bottle">POB</div>
                                        </div>
                                        <div
                                            @click="pickZone('lav_a', '{{ $oemLayout['family'] === 'A320' ? 'Forward Lavatory F (LH)' : 'Forward Lavatory A (LH)' }}')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'lav_a' }"
                                            class="ach-comp-box {{ $detailZone === 'lav_a' ? 'is-active' : '' }} {{ ($cabinComponentMap['lav_a']['open'] ?? ($cabinZoneStats['fwd_lav']['open'] ?? 0)) > 0 ? 'has-open' : '' }}"
                                            title="{{ $oemLayout['family'] === 'A320' ? 'Forward Lavatory F (LH)' : 'Forward Lavatory A (LH)' }}"
                                        >
                                            {{ $oemLayout['family'] === 'A320' ? 'LAV F (LH)' : 'LAV A (LH)' }}
                                            @if(($cabinComponentMap['lav_a']['open'] ?? 0) > 0)
                                                <span class="ach-seat-pulse"></span>
                                            @endif
                                        </div>
                                        <div
                                            @click="pickZone('entry_light_fwd', 'Entry Door 1L')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_fwd' }"
                                            class="ach-door-node {{ $detailZone === 'entry_light_fwd' ? 'is-active' : '' }} {{ ($cabinComponentMap['entry_light_fwd']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                            title="Entry Door 1L (Passenger Boarding Door) & Entry Light"
                                        >
                                            DOOR 1L
                                        </div>
                                    </div>
                                </div>

                                {{-- Forward Curtain Divider (TIRAI FWD) --}}
                                <div
                                    @click="pickZone('curtain_fwd', 'Tirai Pembatas Depan')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'curtain_fwd' }"
                                    class="ach-curtain-divider {{ $detailZone === 'curtain_fwd' ? 'is-active' : '' }} {{ ($cabinComponentMap['curtain_fwd']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                    title="Tirai Pembatas Depan (Forward Galley Curtain) — Klik untuk filter"
                                >
                                    <div class="ach-curtain-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16M20 4v16M4 4c4 2 8-2 12 0s4-2 4-2v16s-2 2-4 2-8-2-12 0z"/></svg>
                                    </div>
                                    <span class="ach-curtain-text">TIRAI FWD</span>
                                    @if(($cabinComponentMap['curtain_fwd']['open'] ?? 0) > 0)
                                        <span class="ach-seat-pulse" style="top: 2px; right: 2px;"></span>
                                    @endif
                                </div>

                                {{-- Seating Rows (Nose LEFT -> Top=RH F,E,D | Aisle | Bottom=LH C,B,A) --}}
                                <div class="ach-seats-grid">
                                    {{-- BUSINESS CLASS (Rows 1 to business_rows, 2-2: Top RH F, D | Aisle | Bottom LH C, A) --}}
                                    @if($oemLayout['has_business'])
                                        @for($row = 1; $row <= $oemLayout['business_rows']; $row++)
                                            <div class="ach-seat-col-group" style="padding: 0 2px;">
                                                {{-- Business Starboard (Top / RH): Seats F (window), D (aisle) --}}
                                                @foreach(['F', 'D'] as $col)
                                                    @php
                                                        $sId = sprintf('%02d%s', $row, $col);
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = 'Bisnis ' . $sId . ' (RH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn ach-business-seat {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endforeach

                                                {{-- Central Aisle Row Label + Ceiling Light --}}
                                                <div
                                                    @click="pickZone('ceiling_light', 'Ceiling Light')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'ceiling_light' }"
                                                    class="ach-aisle-label"
                                                    title="Baris Bisnis {{ $row }} • Ceiling Light"
                                                    style="cursor: pointer;"
                                                >
                                                    {{ $row }}
                                                </div>

                                                {{-- Business Port (Bottom / LH): Seats C (aisle), A (window) --}}
                                                @foreach(['C', 'A'] as $col)
                                                    @php
                                                        $sId = sprintf('%02d%s', $row, $col);
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = 'Bisnis ' . $sId . ' (LH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn ach-business-seat {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endfor

                                        {{-- Class Divider Curtain --}}
                                        <div
                                            @click="pickZone('curtain_divider', 'Tirai Pembatas Kelas')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'curtain_divider' }"
                                            class="ach-curtain-divider {{ $detailZone === 'curtain_divider' ? 'is-active' : '' }} {{ ($cabinComponentMap['curtain_divider']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                            title="Tirai Pembatas Kelas (Class Divider Curtain) — Klik untuk filter"
                                        >
                                            <div class="ach-curtain-icon">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16M20 4v16M4 4c4 2 8-2 12 0s4-2 4-2v16s-2 2-4 2-8-2-12 0z"/></svg>
                                            </div>
                                            <span class="ach-curtain-text">TIRAI</span>
                                            @if(($cabinComponentMap['curtain_divider']['open'] ?? 0) > 0)
                                                <span class="ach-seat-pulse" style="top: 2px; right: 2px;"></span>
                                            @endif
                                        </div>
                                    @endif

                                    {{-- ECONOMY CLASS (Top=RH F,E,D | Aisle | Bottom=LH C,B,A) --}}
                                    @php
                                        $ecoStart = $oemLayout['economy_start_row'] ?? ($oemLayout['has_business'] ? ($oemLayout['business_rows'] + 1) : 1);
                                        $missingSeatSet = array_flip($oemLayout['missing_seats'] ?? []);
                                    @endphp
                                    @for($row = $ecoStart; $row <= $oemLayout['max_row']; $row++)
                                        @continue(in_array($row, $oemLayout['skip_rows'] ?? [], true))
                                        {{-- Overwing Exit Row Marker --}}
                                        @if(in_array($row, $oemLayout['exit_rows'], true))
                                            <div class="ach-exit-divider" title="Pintu Darurat Sayap (Overwing Exit Row {{ $row }})">EXIT</div>
                                        @endif

                                        {{-- Boeing 737-900ER / MAX 9 Mid-Cabin Emergency Exit Doors (Door 3R Top / Door 3L Bottom) --}}
                                        @if(isset($oemLayout['mid_exit_row']) && $row === $oemLayout['mid_exit_row'])
                                            <div class="ach-mid-exit-block" @click="pickZone('mid_exit', 'Mid-Cabin Exit 3R/3L')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'mid_exit' }" title="Mid-Cabin Emergency Exit Doors 3R/3L (Row {{ $row }})">
                                                <span class="ach-mid-exit-tag">DOOR 3R</span>
                                                <div class="ach-exit-divider" style="margin: 4px 0;">EXIT 3</div>
                                                <span class="ach-mid-exit-tag">DOOR 3L</span>
                                            </div>
                                        @endif

                                        <div class="ach-seat-col-group">
                                            {{-- Starboard (Top / RH): F (window), E (middle), D (aisle) --}}
                                            @foreach(array_reverse($oemLayout['right_cols']) as $col)
                                                @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                @if(isset($missingSeatSet[$sId]))
                                                    <span style="width: 26px; height: 24px; display: inline-block; opacity: 0.16; border: 1px dashed var(--cbm-card-border); border-radius: 0.3rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                @else
                                                    @php
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = $sId . ' (RH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach

                                            {{-- Central Aisle Row Label & Ceiling Light Rail --}}
                                            <div
                                                @click="pickZone('ceiling_light', 'Ceiling Light')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'ceiling_light' }"
                                                class="ach-aisle-label"
                                                title="Row {{ $row }} &bull; Ceiling Light Track"
                                                style="cursor: pointer;"
                                            >
                                                {{ $row }}
                                            </div>

                                            {{-- Port (Bottom / LH): C (aisle), B (middle), A (window) --}}
                                            @foreach(array_reverse($oemLayout['left_cols']) as $col)
                                                @php $sId = sprintf('%02d%s', $row, $col); @endphp
                                                @if(isset($missingSeatSet[$sId]))
                                                    <span style="width: 26px; height: 24px; display: inline-block; opacity: 0.16; border: 1px dashed var(--cbm-card-border); border-radius: 0.3rem;" title="{{ $sId }} (Omitted per LOPA)"></span>
                                                @else
                                                    @php
                                                        $sData = $cabinSeatMap[$sId] ?? null;
                                                        $hasOpen = $sData && $sData['open'] > 0;
                                                        $hasClosed = $sData && $sData['closed'] > 0;
                                                        $isSelected = ($detailSeat === $sId);
                                                        $seatClass = $isSelected ? 'is-selected-seat' : ($hasOpen ? 'ach-seat-open' : ($hasClosed ? 'ach-seat-closed' : ''));
                                                        $tooltip = $sId . ' (LH)' . ($hasOpen ? " ({$sData['open']} Defect Open)" : ($hasClosed ? " ({$sData['closed']} Closed)" : ''));
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="pickSeat('{{ $sId }}', 'Kursi {{ $sId }}')" :class="{ 'is-selected-seat': selectedKind === 'seat' && selectedKey === '{{ $sId }}' }"
                                                        class="ach-seat-btn {{ $seatClass }}"
                                                        title="{{ $tooltip }}"
                                                    >
                                                        {{ $col }}
                                                        @if($hasOpen)
                                                            <span class="ach-seat-pulse"></span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endfor
                                </div>

                                {{-- AFT Lavatories right behind passenger seats (RH Starboard Top & LH Port Bottom) --}}
                                <div class="ach-aft-lav-col">
                                    <div
                                        @click="pickZone('lav_c', '{{ $oemLayout['family'] === 'A320' ? 'SpaceFlex AFT Lavatory R (RH)' : 'AFT Lavatory C (RH)' }}')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'lav_c' }"
                                        class="ach-comp-box {{ $detailZone === 'lav_c' ? 'is-active' : '' }} {{ ($cabinComponentMap['lav_c']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                        title="{{ $oemLayout['family'] === 'A320' ? 'SpaceFlex AFT Lavatory R (RH)' : 'AFT Lavatory C (RH Starboard)' }}"
                                    >
                                        {{ $oemLayout['family'] === 'A320' ? 'LAV R (RH)' : 'LAV C (RH)' }}
                                        @if(($cabinComponentMap['lav_c']['open'] ?? 0) > 0)
                                            <span class="ach-seat-pulse"></span>
                                        @endif
                                    </div>
                                    <div
                                        @click="pickZone('lav_b', '{{ $oemLayout['family'] === 'A320' ? 'SpaceFlex AFT Lavatory L (LH)' : 'AFT Lavatory B (LH)' }}')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'lav_b' }"
                                        class="ach-comp-box {{ $detailZone === 'lav_b' ? 'is-active' : '' }} {{ ($cabinComponentMap['lav_b']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                        title="{{ $oemLayout['family'] === 'A320' ? 'SpaceFlex AFT Lavatory L (LH)' : 'AFT Lavatory B (LH Port)' }}"
                                    >
                                        {{ $oemLayout['family'] === 'A320' ? 'LAV L (LH)' : 'LAV B (LH)' }}
                                        @if(($cabinComponentMap['lav_b']['open'] ?? 0) > 0)
                                            <span class="ach-seat-pulse"></span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Aft Curtain Divider (TIRAI AFT) --}}
                                <div
                                    @click="pickZone('curtain_aft', 'Tirai Pembatas Belakang')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'curtain_aft' }"
                                    class="ach-curtain-divider {{ $detailZone === 'curtain_aft' ? 'is-active' : '' }} {{ ($cabinComponentMap['curtain_aft']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                    title="Tirai Pembatas Belakang (Aft Cabin Curtain) — Klik untuk filter"
                                >
                                    <div class="ach-curtain-icon">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16M20 4v16M4 4c4 2 8-2 12 0s4-2 4-2v16s-2 2-4 2-8-2-12 0z"/></svg>
                                    </div>
                                    <span class="ach-curtain-text">TIRAI AFT</span>
                                    @if(($cabinComponentMap['curtain_aft']['open'] ?? 0) > 0)
                                        <span class="ach-seat-pulse" style="top: 2px; right: 2px;"></span>
                                    @endif
                                </div>

                                {{-- AFT Vestibule: Doors 2R (Top RH) / 2L (Bottom LH) + Jumpseats FA 4 & FA 3 --}}
                                <div class="ach-aft-vestibule">
                                    {{-- Starboard Side (Top / RH): Service Door 2R + FA 4 Jumpseat & FAK --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div
                                            @click="pickZone('entry_light_aft', 'AFT Service Door 2R')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_aft' }"
                                            class="ach-door-node {{ $detailZone === 'entry_light_aft' ? 'is-active' : '' }}"
                                            title="AFT Service Door 2R"
                                        >
                                            DOOR 2R
                                        </div>
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="Flight Attendant 4 Jumpseat">FA 4</div>
                                            <div @click="pickZone('fak', 'First Aid Kit')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'fak' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="First Aid Kit">FAK</div>
                                        </div>
                                    </div>

                                    {{-- Port Side (Bottom / LH): FA 3 Jumpseat & POB + Entry Door 2L --}}
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <div style="display: flex; gap: 2px; width: 100%;">
                                            <div @click="pickZone('jumpseat', 'FA Jumpseat')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'jumpseat' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="Flight Attendant 3 Jumpseat">FA 3</div>
                                            <div @click="pickZone('pob', 'Portable Oxygen Bottle')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'pob' }" class="ach-equip-badge" style="font-size: 0.52rem;" title="Portable Oxygen Bottle">POB</div>
                                        </div>
                                        <div
                                            @click="pickZone('entry_light_aft', 'AFT Passenger Door 2L')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'entry_light_aft' }"
                                            class="ach-door-node {{ $detailZone === 'entry_light_aft' ? 'is-active' : '' }} {{ ($cabinComponentMap['entry_light_aft']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                            title="AFT Passenger Door 2L & Entry Light"
                                        >
                                            DOOR 2L
                                        </div>
                                    </div>
                                </div>

                                {{-- Rear Galley Complex --}}
                                <div class="ach-aft-galley-complex">
                                    <div
                                        @click="pickZone('aft_galley', 'AFT Galley Complex')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'aft_galley' }"
                                        class="ach-comp-box {{ $detailZone === 'aft_galley' ? 'is-active' : '' }} {{ ($cabinZoneStats['aft_galley']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                                        style="height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 0.5rem 0.2rem;"
                                        title="AFT Galley Complex (G2 Galley)"
                                    >
                                        <span style="font-weight: 900; font-size: 0.68rem;">{{ $oemLayout['family'] === 'A320' ? 'G4/G5' : 'G2' }}</span>
                                        <span style="font-size: 0.55rem; color: var(--cbm-text-muted);">GALLEY</span>
                                    </div>
                                </div>

                                {{-- Tail Cone & APU Exhaust --}}
                                <div class="ach-tail-cone" title="Tail Cone & APU (Auxiliary Power Unit)">
                                    <svg style="width: 1rem; height: 1rem; color: var(--cbm-text-muted);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                    </svg>
                                    <span style="font-size: 0.52rem; font-weight: 900; letter-spacing: 0.05em; color: var(--cbm-text-muted); text-align: center;">
                                        APU CONE
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Bottom Track: Window Light LH (Port Side — BOTTOM when nose faces LEFT) --}}
                        <div
                            @click="pickZone('window_light_lh', 'Window Light LH (Port)')" :class="{ 'is-active': selectedKind === 'zone' && selectedKey === 'window_light_lh' }"
                            class="ach-window-strip ach-window-strip-bottom {{ $detailZone === 'window_light_lh' ? 'is-active' : '' }} {{ ($cabinComponentMap['window_light_lh']['open'] ?? 0) > 0 ? 'has-open' : '' }}"
                            title="Window Light LH (Port Side) — Klik untuk filter riwayat lampu jendela kiri"
                        >
                            <div class="ach-light-label">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/><circle cx="12" cy="12" r="4"/></svg>
                                <span>WINDOW LIGHT LH (PORT) &bull; {{ $oemLayout['name'] }}</span>
                            </div>
                            <div class="ach-window-dots">
                                @for($i = 1; $i <= $oemLayout['max_row']; $i++)
                                    <span class="ach-wdot" title="Window Light LH Row {{ $i }}"></span>
                                @endfor
                            </div>
                            @if(($cabinComponentMap['window_light_lh']['open'] ?? 0) > 0)
                                <span class="ach-z-badge" style="background: rgba(245, 158, 11, 0.25); color: #d97706; font-weight: 800; font-size: 0.65rem;">
                                    {{ $cabinComponentMap['window_light_lh']['open'] }} Open
                                </span>
                            @else
                                <span class="ach-light-status">OK</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Instant 0ms Cabin Location Defect Inspector Panel --}}
                @include('livewire.aircraft.partials.location-inspector-panel', ['panelScope' => 'cabin'])
            </div>
            </div>

            {{-- Interactive Aircraft Cabin Carpet Layout (Official A320 / A330 Drawings & Fleet Zones) --}}
            <div x-show="blueprintTab === 'carpet' || blueprintTab === 'both'" x-cloak x-transition.opacity.duration.150ms>
                @include('livewire.aircraft.partials.carpet-blueprint')
            </div>

            {{-- Detailed Aircraft Exterior View & Painting Indicators (R11) --}}
            <div x-show="blueprintTab === 'exterior' || blueprintTab === 'both'" x-cloak x-transition.opacity.duration.150ms>
                @include('livewire.aircraft.partials.exterior-blueprint')
            </div>
            </div>

        {{-- ========================================================== --}}
        {{-- MODAL 1: INSPECT JOB DETAIL (RINCIAN LENGKAP PENGERJAAN)   --}}
        {{-- ========================================================== --}}
        @if($showDetailModal && $activeJob)
            <div wire:key="ach-modal-job-detail" class="cbm-modal-overlay" wire:click.self="closeJobDetail" x-data x-on:keydown.escape.window="$wire.closeJobDetail()">
                <div class="cbm-modal-panel" style="max-width: 48rem;" @click.stop role="dialog" aria-modal="true">
                    {{-- Header --}}
                    <div class="cbm-modal-header" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                                <span class="ach-src-pill ach-src-{{ $activeJob['source_type'] ?? 'daily' }}">
                                    {{ $activeJob['source_label'] ?? 'Daily Report' }}
                                </span>
                                <span class="ach-mod-pill ach-mod-{{ $activeJob['module'] }}">{{ $activeJob['module'] }}</span>
                                <span style="font-family: monospace; font-size: 0.85rem; font-weight: 800; color: var(--cbm-blue);">{{ $activeJob['doc_no'] }}</span>
                                @php
                                    $mIsOpen = $activeJob['state'] === 'open';
                                    $mIsHold = str_contains($activeJob['status'], 'HOLD') || str_contains($activeJob['status'], 'DELAY');
                                    $mStatusClass = ! $mIsOpen ? 'ach-status-closed' : ($mIsHold ? 'ach-status-hold' : 'ach-status-open');
                                @endphp
                                <span class="ach-status-pill {{ $mStatusClass }}">
                                    @if($mIsOpen)
                                        <span class="ach-dot-live"></span>
                                    @endif
                                    {{ $activeJob['status'] }}
                                </span>
                            </div>
                            <h3 class="cbm-modal-title" style="font-size: 1.15rem; margin: 0;">{{ $selectedReg }} &bull; Detail Item (Rincian Pengerjaan)</h3>
                            <p class="cbm-modal-subtitle" style="margin-top: 0.2rem;">
                                {{ $activeJob['source_label'] ?? 'Daily Report' }} &bull; {{ $activeJob['category'] }} &bull; Station {{ $activeJob['station'] }} {{ !empty($activeJob['korhub']) ? '(' . $activeJob['korhub'] . ')' : '' }}
                            </p>
                        </div>
                        <button type="button" class="cbm-modal-close" wire:click="closeJobDetail" aria-label="Tutup">&times;</button>
                    </div>

                    {{-- Body --}}
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 1.25rem;">
                        {{-- Quick Metadata Grid --}}
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 0.75rem; background: var(--cbm-bg-subtle); padding: 0.85rem 1rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border);">
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">Tanggal</div>
                                <div style="font-size: 0.82rem; font-weight: 700; color: var(--cbm-text); margin-top: 0.15rem;">{{ $activeJob['date_display'] }}</div>
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $activeJob['time_meta'] }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">Sumber Data</div>
                                <div style="font-size: 0.82rem; font-weight: 800; color: var(--cbm-blue); margin-top: 0.15rem;">
                                    {{ $activeJob['source_label'] ?? 'Daily Report' }}
                                </div>
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">{{ $activeJob['module'] }} Log</div>
                            </div>
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">Status &amp; Station</div>
                                @if($mIsOpen)
                                    <div style="font-size: 0.82rem; font-weight: 800; color: #d97706; margin-top: 0.15rem;">
                                        Found at {{ $activeJob['found_station'] ?? $activeJob['station'] }}
                                    </div>
                                    <div style="font-size: 0.7rem; color: #d97706;">Pending Rectification</div>
                                @else
                                    <div style="font-size: 0.82rem; font-weight: 800; color: #10b981; margin-top: 0.15rem;">
                                        Solved at {{ $activeJob['resolved_station'] ?? $activeJob['station'] }}
                                    </div>
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">Closed on {{ $activeJob['date_display'] }}</div>
                                @endif
                            </div>
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">ATA Chapter</div>
                                <div style="font-size: 0.82rem; font-weight: 700; color: var(--cbm-text); margin-top: 0.15rem;">{{ $activeJob['ata'] ?: '-' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">Part Number</div>
                                <div style="font-size: 0.82rem; font-weight: 700; color: var(--cbm-text); margin-top: 0.15rem;">{{ $activeJob['part_number'] ?: '-' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">Man Power / MH</div>
                                <div style="font-size: 0.82rem; font-weight: 700; color: var(--cbm-text); margin-top: 0.15rem;">
                                    {{ $activeJob['manpower_meta'] ?: '-' }}
                                </div>
                            </div>
                            @if(!empty($activeJob['due_date']))
                                <div>
                                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: #f59e0b; letter-spacing: 0.05em;">Due Date</div>
                                    <div style="font-size: 0.82rem; font-weight: 800; color: #f59e0b; margin-top: 0.15rem;">{{ $activeJob['due_date'] }}</div>
                                </div>
                            @endif
                        </div>

                        {{-- Defect --}}
                        <div>
                            <label style="display: block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                                Defect
                            </label>
                            <div style="padding: 0.85rem 1rem; border-radius: 0.65rem; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border); font-size: 0.88rem; line-height: 1.55; color: var(--cbm-text);">
                                {{ $activeJob['description'] ?: '-' }}
                            </div>
                        </div>

                        {{-- Note --}}
                        @if(!empty($activeJob['remarks']))
                            <div>
                                <label style="display: block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                                    Note
                                </label>
                                <div style="padding: 0.75rem 1rem; border-radius: 0.65rem; background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(245, 158, 11, 0.25); font-size: 0.82rem; color: var(--cbm-text); line-height: 1.5;">
                                    {{ $activeJob['remarks'] }}
                                </div>
                            </div>
                        @endif

                        {{-- Personel: Inspector / Surveillance / Technician --}}
                        <div>
                            <label style="display: block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em; margin-bottom: 0.35rem;">
                                {{ $activeJob['personnel_label'] ?? 'Technician / Inspector' }}
                            </label>
                            @if(!empty($activeJob['performers']))
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.5rem;">
                                    @foreach($activeJob['performers'] as $p)
                                        <div style="display: flex; align-items: center; gap: 0.65rem; padding: 0.55rem 0.85rem; border-radius: 0.55rem; background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border);">
                                            <div style="width: 2rem; height: 2rem; border-radius: 999px; background: rgba(53, 91, 245, 0.14); color: var(--cbm-blue); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem; flex-shrink: 0;">
                                                {{ strtoupper(substr($p['name'] ?? 'U', 0, 1)) }}
                                            </div>
                                            <div style="min-width: 0;">
                                                <div style="font-size: 0.8rem; font-weight: 700; color: var(--cbm-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    {{ $p['name'] }}
                                                </div>
                                                @if(!empty($p['nik']))
                                                    <div style="font-size: 0.7rem; font-family: monospace; color: var(--cbm-text-muted);">
                                                        ID: {{ $p['nik'] }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div style="font-size: 0.85rem; color: var(--cbm-text-muted); padding: 0.25rem 0;">
                                    &mdash;
                                </div>
                            @endif
                        </div>

                        {{-- Bukti Foto Pengerjaan --}}
                        @if(!empty($activeJob['photos']))
                            <div>
                                <label style="display: block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em; margin-bottom: 0.45rem;">
                                    Bukti Foto Pengerjaan ({{ count($activeJob['photos']) }} Foto)
                                </label>
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 0.65rem;">
                                    @foreach($activeJob['photos'] as $photo)
                                        <button
                                            type="button"
                                            wire:click="openPhotoPreview('{{ $photo['url'] }}', '{{ addslashes($photo['label'] . ' — ' . $activeJob['doc_no']) }}')"
                                            style="border: 1px solid var(--cbm-card-border); border-radius: 0.6rem; overflow: hidden; background: var(--cbm-bg-subtle); cursor: pointer; padding: 0; text-align: left;"
                                            class="ach-photo-thumb"
                                        >
                                            <div style="width: 100%; height: 95px; background: #000; overflow: hidden; display: flex; align-items: center; justify-content: center;">
                                                <img src="{{ $photo['url'] }}" alt="{{ $photo['label'] }}" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy">
                                            </div>
                                            <div style="padding: 0.35rem 0.5rem; font-size: 0.68rem; font-weight: 600; color: var(--cbm-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                {{ $photo['label'] }}
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Link Laporan PDF jika ada --}}
                        @if(!empty($activeJob['pdf_url']))
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 1rem; border-radius: 0.65rem; background: rgba(53, 91, 245, 0.08); border: 1px solid rgba(53, 91, 245, 0.25);">
                                <div>
                                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--cbm-blue);">Laporan Inspeksi &amp; Surveillance PDF</div>
                                    <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">Dokumen PDF resmi hasil audit berkala kabin pesawat.</div>
                                </div>
                                <a href="{{ $activeJob['pdf_url'] }}" target="_blank" class="ach-inspect-mini-btn" style="text-decoration: none;">
                                    <span>Buka PDF</span>
                                    <svg style="width:0.75rem;height:0.75rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 00-.75.75v8.5c0 .414.336.75.75.75h11.5a.75.75 0 00.75-.75v-8.5a.75.75 0 00-.75-.75H4.25zm5.5 2.75a.75.75 0 00-1.5 0v3.44l-.72-.72a.75.75 0 10-1.06 1.06l2 2a.75.75 0 001.06 0l2-2a.75.75 0 10-1.06-1.06l-.72.72V8.25z" clip-rule="evenodd"/></svg>
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Footer --}}
                    <div class="cbm-modal-footer" style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                        <button type="button" wire:click="closeJobDetail" class="mod-btn-outline" style="padding: 0.45rem 1.15rem; font-size: 0.78rem;">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ========================================================== --}}
        {{-- MODAL 2: PHOTO PREVIEW LIGHTBOX                            --}}
        {{-- ========================================================== --}}
        @if($previewPhotoUrl)
            <div wire:key="ach-modal-photo-preview" class="cbm-modal-overlay" style="z-index: 10000; background: rgba(10, 10, 15, 0.88); backdrop-filter: blur(8px); padding: 1.25rem;" wire:click.self="closePhotoPreview" x-data x-on:keydown.escape.window="$wire.closePhotoPreview()">
                <div class="cbm-modal-panel" style="max-width: 52rem; width: 100%; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1rem; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.6);" @click.stop role="dialog" aria-modal="true">
                    <div class="cbm-modal-header" style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 1.15rem; border-bottom: 1px solid var(--cbm-card-border);">
                        <div style="min-width: 0;">
                            <h4 class="cbm-modal-title" style="font-size: 0.95rem; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $previewPhotoLabel ?: 'Bukti Foto Pengerjaan' }}
                            </h4>
                            <p class="cbm-modal-subtitle" style="margin-top: 0.15rem; font-size: 0.72rem;">
                                {{ $selectedReg }} &bull; Dokumentasi Visual Pengerjaan
                            </p>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                            <a href="{{ $previewPhotoUrl }}" target="_blank" download class="mod-btn-outline" style="padding: 0.32rem 0.7rem; font-size: 0.72rem; text-decoration: none;" title="Buka gambar ukuran penuh di tab baru">
                                Buka Asli &nearr;
                            </a>
                            <button type="button" class="cbm-modal-close" wire:click="closePhotoPreview" aria-label="Tutup">&times;</button>
                        </div>
                    </div>
                    <div style="padding: 1rem; background: #000; display: flex; align-items: center; justify-content: center; min-height: 280px; max-height: 72vh; overflow: hidden;">
                        <img src="{{ $previewPhotoUrl }}" alt="{{ $previewPhotoLabel ?: 'Foto Bukti' }}" style="max-width: 100%; max-height: 68vh; object-fit: contain; border-radius: 0.35rem;">
                    </div>
                </div>
            </div>
        @endif
        </div>
    @endif
</div>
