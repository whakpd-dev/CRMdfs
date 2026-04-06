<!-- core:css -->
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/core/core.css') }}">
<!-- endinject -->
<!-- plugin css for this page -->
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.css') }}">
<!-- end plugin css for this page -->
<!-- inject:css -->
<link rel="stylesheet" href="{{ customAsset('admin/assets/fonts/feather-font/css/iconfont.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/flag-icon-css/css/flag-icon.min.css') }}">
<!-- endinject -->
<!-- Layout styles -->
<!-- End layout styles -->
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/datatables.net-bs4/dataTables.bootstrap4.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/select2/select2.min.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/sweetalert2/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/assets/css/demo_1/style.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/css/custom.css') }}" />
<link rel="stylesheet" href="{{ customAsset('admin/css/mobile.css') }}?v=6" />
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/dropzone/dropzone.min.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/assets/vendors/dropify/dist/dropify.min.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/css/flatpickr.min.css') }}">
<link rel="stylesheet" href="{{ customAsset('admin/css/monthSelect.css') }}">
<style>
    .count-indicator {
        position: absolute;
        top: -5px;
    }

    .count-indicator .count {
        aspect-ratio: 1/1;
        display: block;
    }

    .bg-success-subtle {
        background: #28a7451a;
    }

    .bg-warning-subtle {
        background: #ffc1071a;
    }

    .bg-orange-subtle {
        background: #fd7e141a;
    }

    .bg-primary-subtle {
        background: #17a2b81a;
    }

    .bg-danger-subtle {
        background: #dc35451a;
    }

    .bg-danger-2-subtle {
        background: #fd7e141a;
    }

    /* Treant.js Subdivision Tree Styles */
    .subdivision-node {
        border: 2px solid #ccc;
        border-radius: 8px;
        padding: 10px;
        background: #fff;
        text-align: center;
        min-width: 120px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .subdivision-node.root-node {
        background: #FFD700;
        border-color: #DAA520;
        font-weight: bold;
    }

    .subdivision-node.colored-node {
        color: #fff;
        font-weight: 500;
    }

    /* Subdivision color classes */
    .subdivision-color-ffd700 {
        background-color: #FFD700 !important;
    }

    .subdivision-color-ff6b6b {
        background-color: #FF6B6B !important;
    }

    .subdivision-color-4ecdc4 {
        background-color: #4ECDC4 !important;
    }

    .subdivision-color-45b7d1 {
        background-color: #45B7D1 !important;
    }

    .subdivision-color-96ceb4 {
        background-color: #96CEB4 !important;
    }

    .subdivision-color-ffeaa7 {
        background-color: #FFEAA7 !important;
    }

    .subdivision-color-dda0dd {
        background-color: #DDA0DD !important;
    }

    .subdivision-color-98d8c8 {
        background-color: #98D8C8 !important;
    }

    .subdivision-color-f7dc6f {
        background-color: #F7DC6F !important;
    }

    .subdivision-color-bb8fce {
        background-color: #BB8FCE !important;
    }

    .subdivision-color-85c1e9 {
        background-color: #85C1E9 !important;
    }

    .subdivision-color-f8c471 {
        background-color: #F8C471 !important;
    }

    .subdivision-color-82e0aa {
        background-color: #82E0AA !important;
    }

    .subdivision-color-f1948a {
        background-color: #F1948A !important;
    }

    .subdivision-color-aed6f1 {
        background-color: #AED6F1 !important;
    }

    .subdivision-color-a9dfbf {
        background-color: #A9DFBF !important;
    }

    .subdivision-color-f9e79f {
        background-color: #F9E79F !important;
    }

    .subdivision-color-d7bde2 {
        background-color: #D7BDE2 !important;
    }

    .subdivision-color-fad7a0 {
        background-color: #FAD7A0 !important;
    }

    .subdivision-color-a3e4d7 {
        background-color: #A3E4D7 !important;
    }

    .subdivision-color-d5a6bd {
        background-color: #D5A6BD !important;
    }

    .subdivision-color-a9cce3 {
        background-color: #A9CCE3 !important;
    }

    .subdivision-color-d4ac0d {
        background-color: #D4AC0D !important;
    }

    .subdivision-color-8e44ad {
        background-color: #8E44AD !important;
    }

    .subdivision-color-2e86ab {
        background-color: #2E86AB !important;
    }

    .subdivision-color-f39c12 {
        background-color: #F39C12 !important;
    }

    .subdivision-color-e74c3c {
        background-color: #E74C3C !important;
    }

    .subdivision-color-27ae60 {
        background-color: #27AE60 !important;
    }

    .subdivision-color-9b59b6 {
        background-color: #9B59B6 !important;
    }

    .subdivision-color-3498db {
        background-color: #3498DB !important;
    }



    .subdivision-node .plus-icon {
        position: absolute;
        top: -10px;
        right: -10px;
        background: #28a745;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 12px;
        border: 2px solid white;
    }

    .subdivision-node .eye-icon {
        position: absolute;
        top: -10px;
        left: -10px;
        background: #17a2b8;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 12px;
        border: 2px solid white;
    }

    #subdivision-tree {
        width: 100%;
        height: 100%;
        /* overflow: auto; */
        border: 1px solid #ddd;
        border-radius: 8px;
        background: #f8f9fa;
    }

    /* Select2 single + allowClear: × must sit left of the dropdown arrow (all pages) */
    .select2-container--default .select2-selection--single .select2-selection__clear {
        position: absolute;
        right: 32px !important;
        left: auto !important;
        z-index: 3;
        font-size: 1.15rem;
        line-height: 1;
        margin-top: 0;
        color: #666c8a;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-right: 52px !important;
    }
</style>

<!-- Treant.js CDN -->
<link rel="stylesheet" href="{{ customAsset('admin/css/treant.css') }}">
<script src="{{ customAsset('admin/js/raphael.min.js') }}"></script>
<script src="{{ customAsset('admin/js/treant.js') }}"></script>
