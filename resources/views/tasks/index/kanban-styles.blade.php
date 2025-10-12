<style>
    /* Kanban Board Styles */
    .kanban-board-container {
        width: 100%;
        overflow-x: auto;
        padding-bottom: 15px;
        -webkit-overflow-scrolling: touch;
        user-select: none;
        /* Smooth scrolling on iOS */
    }

    .kanban-board {
        display: flex;
        padding: 10px 0;
        min-width: min-content;
        /* Ensure it doesn't shrink below column widths */
    }

    .kanban-column-wrapper {
        flex: 0 0 280px;
        /* Fixed width columns - reduced to fit 4 columns */
        margin-right: 15px;
        height: 100%;
        background-color: #FFFFFF;
        border-radius: 20px;
        padding: 10px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
    }

    .kanban-column-wrapper:last-child {
        margin-right: 0;
    }

    .kanban-column-header {
        padding: 10px;
    }

    .kanban-column {
        min-height: 300px;
        background-color: #FFFFFF;
        overflow-y: auto;
        scrollbar-width: thin;

        padding: 10px;
    }

    /* Task Card Styles */
    .task-card {
        cursor: grab;
        transition: all 0.2s ease;
        background-color: #00AAFF1A;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);

        border-radius: 8px;
        padding-top: 8px;
        padding-right: 12px;
        padding-bottom: 8px;
        padding-left: 12px;

    }

    .task-card:hover {
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    /* Mobile optimizations */
    @media (max-width: 767px) {
        .kanban-column-wrapper {
            flex: 0 0 280px;
            /* Slightly smaller on mobile */
        }

        .kanban-column {
            min-height: 70vh;
            /* Taller columns on mobile for better drag area */
        }

        /* Visual indicator for horizontal scrolling */
        .kanban-board-container::after {
            content: '';
            position: absolute;
            top: 50%;
            right: 10px;
            width: 30px;
            height: 30px;
            background: rgba(0, 170, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
            pointer-events: none;
        }

        @keyframes pulse {
            0% {
                opacity: 0.6;
                transform: scale(1);
            }

            50% {
                opacity: 0.3;
                transform: scale(1.1);
            }

            100% {
                opacity: 0.6;
                transform: scale(1);
            }
        }
    }

    .task-status-circle .circle {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 1px #e0e0e0;
    }

    /* SortableJS Styles */
    .task-card-ghost {
        opacity: 0.6;
        background-color: #f0f7ff;
    }

    .task-card-chosen {
        box-shadow: 0 0 0 2px #4361ee;
    }

    .task-card-drag {
        opacity: 0.8;
    }

    /* Fallback mode styles for better touch dragging */
    .task-card-fallback {
        opacity: 0.9;
        position: absolute !important;
        z-index: 9999 !important;
        pointer-events: none;
        transform: translate3d(0, 0, 0) !important;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
    }

    /* Custom scrollbar for kanban columns */
    .kanban-column::-webkit-scrollbar {
        width: 4px;
    }

    .kanban-column::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .kanban-column::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .kanban-column::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    /* Notification styles */
    #notifications {
        width: 300px;
    }

    #notifications .alert {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        border-left: 4px solid;
    }

    .status-circle-clickable {
        position: relative;
    }

    .status-circle-clickable .hover-icon {
        display: none;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        color: green;
        font-size: 1.2rem;
    }

    .status-circle-clickable:hover .hover-icon {
        display: block;
    }

    .badge-danger {
        background-color: #FF00001A;
        color: #000000;
    }

    .badge-warning {
        background-color: #ff7f001a;
        color: #000000;
    }

    .badge-success {
        background-color: #00ff1c1a;
        color: #000000;
    }


    .kanban-card-high {
        background-color: #FF00001A;
    }

    .kanban-card-medium {
        background-color: #ff7f001a;
    }

    .kanban-card-low {
        background-color: #00ff1c1a;
    }

    .task-description {
        border-radius: 10px;
        padding-top: 8px;
        padding-right: 12px;
        padding-bottom: 8px;
        padding-left: 12px;
        background: #00AAFF1A;
        box-shadow: 0px 1px 5px 0px #3C3A3A40;
    }

    .task-modal-list-item {
        display: flex;
        align-items: center;
        gap: 4px;
        border-radius: 2px;
        padding-top: 8px;
        padding-right: 12px;
        padding-bottom: 8px;
        padding-left: 12px;
        background: #6868681A;

    }

    /* User Avatars in Task Cards */
    .task-users-footer {
        padding-top: 8px;
        margin-top: 8px;
    }

    .user-avatar-container {
        position: relative;
        cursor: pointer;
    }

    .user-avatar {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        transition: all 0.2s ease;
    }

    .user-avatar:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    /* Different border colors for different roles */
    .creator-avatar {
        border-color: #28a745;
        /* Green for creator */
    }

    .responsible-avatar {
        border-color: #007bff;
        /* Blue for responsible */
    }

    .observer-avatar {
        border-color: #6c757d;
        /* Gray for observers */
    }

    .user-separator {
        width: 16px;
        height: 16px;
        color: #6c757d;
        opacity: 0.7;
    }

    /* Audi-style user group cluster */
    .user-group-cluster {
        display: flex;
        align-items: center;
        position: relative;
    }

    .user-group-cluster .user-avatar-container {
        margin-left: -8px;
        /* Overlap avatars slightly */
    }

    .user-group-cluster .user-avatar-container:first-child {
        margin-left: 0;
        /* No overlap for first avatar in cluster */
        z-index: 3;
        /* Highest z-index for responsible (first in cluster) */
    }

    .user-group-cluster .user-avatar-container:nth-child(2) {
        z-index: 2;
    }

    .user-group-cluster .user-avatar-container:nth-child(3) {
        z-index: 1;
    }

    .user-group-cluster .user-avatar-container:nth-child(n+4) {
        z-index: 0;
    }

    /* Ensure avatars in cluster have proper positioning */
    .user-group-cluster .user-avatar {
        position: relative;
        border-width: 3px;
        /* Slightly thicker border for better separation */
    }

    /* Tooltip styling improvements */
    .tooltip-inner {
        background-color: #333;
        color: #fff;
        border-radius: 4px;
        padding: 8px 12px;
        font-size: 12px;
        max-width: 200px;
    }

    .tooltip.bs-tooltip-top .arrow::before {
        border-top-color: #333;
    }

    .tooltip.bs-tooltip-bottom .arrow::before {
        border-bottom-color: #333;
    }

    .tooltip.bs-tooltip-left .arrow::before {
        border-left-color: #333;
    }

    .tooltip.bs-tooltip-right .arrow::before {
        border-right-color: #333;
    }
</style>
