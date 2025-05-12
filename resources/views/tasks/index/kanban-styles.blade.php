<style>
    /* Kanban Board Styles */
    .kanban-board {
        padding: 10px 0;
    }

    .kanban-column-wrapper {
        height: 100%;
        background-color: #FFFFFF;
        border-radius: 20px;
        padding: 10px;
    }

    .kanban-column-header {
        padding: 10px;
    }

    .kanban-column {
        min-height: 300px;
        background-color: #FFFFFF;
        max-height: calc(100vh - 250px);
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
</style>
