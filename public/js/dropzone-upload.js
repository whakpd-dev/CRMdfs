/**
 * Dropzone Upload Handler with Progress Bars
 * Handles immediate file upload with individual progress tracking
 */

if (typeof DropzoneUploadHandler === 'undefined') {
    window.DropzoneUploadHandler = class DropzoneUploadHandler {
    constructor(elementId, options = {}) {
        this.elementId = elementId;
        this.options = {
            uploadUrl: options.uploadUrl || '/api/files/upload',
            deleteUrl: options.deleteUrl || '/api/files',
            maxFileSize: options.maxFileSize || null, // null = no limit
            maxFiles: options.maxFiles || null, // null = no limit
            acceptedFiles: options.acceptedFiles || null, // null = all files
            existingFiles: options.existingFiles || [],
            fieldName: options.fieldName || 'uploaded_file_ids', // Custom field name for hidden inputs
            onSuccess: options.onSuccess || null,
            onError: options.onError || null,
            ...options
        };
        
        this.dropzone = null;
        this.uploadedFileIds = [];
        this.existingFileIds = [];
        
        this.init();
    }

    init() {
        const element = document.getElementById(this.elementId);
        if (!element) {
            console.error(`Dropzone element #${this.elementId} not found`);
            return;
        }

        // Get CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        
        // Dropzone configuration
        const dropzoneConfig = {
            url: this.options.uploadUrl,
            paramName: 'file',
            maxFilesize: this.options.maxFileSize,
            maxFiles: this.options.maxFiles,
            acceptedFiles: this.options.acceptedFiles,
            addRemoveLinks: false,
            timeout: 300000, // 5 minutes (300000ms) - increased from default 30 seconds
            dictDefaultMessage: 'Перетащите файлы сюда или нажмите для выбора',
            dictRemoveFile: 'Удалить',
            dictCancelUpload: 'Отменить',
            dictMaxFilesExceeded: 'Превышено максимальное количество файлов',
            autoProcessQueue: true,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            
            // Custom preview template with progress bar
            previewTemplate: this.getPreviewTemplate(),
        };

        // Initialize Dropzone
        this.dropzone = new Dropzone(`#${this.elementId}`, dropzoneConfig);

        // Event handlers
        this.setupEventHandlers();
    }

    setupEventHandlers() {
        // Added file handler - show icon immediately for non-image files
        this.dropzone.on('addedfile', (file) => {
            // For non-image files, replace thumbnail with icon
            if (file.type && !file.type.startsWith('image/') && file.previewElement) {
                const iconName = this.getFileIconClass(file.type);
                const imageElement = file.previewElement.querySelector('.dz-image');
                if (imageElement) {
                    imageElement.innerHTML = `<i data-feather="${iconName}" style="width: 48px; height: 48px; color: #6c757d;"></i>`;
                }
            }
            
            // Initialize Feather icons for all preview elements
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        });

        // Success handler
        this.dropzone.on('success', (file, response) => {
            if (response.success) {
                file.id = response.id;
                file.url = response.url;
                file.preview_url = response.preview_url;
                file.is_image = response.is_image;
                
                // Update thumbnail for non-image files
                if (!response.is_image && file.previewElement) {
                    const iconName = this.getFileIconClass(response.mime_type);
                    const imageElement = file.previewElement.querySelector('.dz-image');
                    if (imageElement) {
                        imageElement.innerHTML = `<i data-feather="${iconName}" style="width: 48px; height: 48px; color: #6c757d;"></i>`;
                    }
                }
                
                // Add to uploaded files array
                this.uploadedFileIds.push(response.id);
                this.updateHiddenInputs();
                
                // Initialize Feather icons (for success mark and file icon)
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
                
                if (this.options.onSuccess) {
                    this.options.onSuccess(file, response);
                }
            }
        });

        // Error handler
        this.dropzone.on('error', (file, errorMessage, xhr) => {
            console.error('Upload error:', errorMessage);
            
            // Initialize Feather icons (for error mark)
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
            
            if (this.options.onError) {
                this.options.onError(file, errorMessage);
            }
        });

        // Remove file handler
        this.dropzone.on('removedfile', (file) => {
            if (file.id) {
                // Call API to mark file for deletion
                this.deleteFile(file.id);
            }
        });

        // Upload progress handler
        this.dropzone.on('uploadprogress', (file, progress, bytesSent) => {
            const progressBar = file.previewElement.querySelector('.dz-upload-progress');
            if (progressBar) {
                progressBar.style.width = progress + '%';
            }
        });
    }

    deleteFile(fileId) {
        fetch(`${this.options.deleteUrl}/${fileId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
                'Accept': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove from arrays
                this.uploadedFileIds = this.uploadedFileIds.filter(id => id !== fileId);
                this.existingFileIds = this.existingFileIds.filter(id => id !== fileId);
                this.updateHiddenInputs();
            }
        })
        .catch(error => {
            console.error('Delete error:', error);
        });
    }

    updateHiddenInputs() {
        // Combine existing and newly uploaded file IDs
        const allFileIds = [...this.existingFileIds, ...this.uploadedFileIds];
        
        // Get or create hidden inputs container
        let container = document.getElementById(`${this.elementId}_hidden_inputs`);
        if (!container) {
            container = document.createElement('div');
            container.id = `${this.elementId}_hidden_inputs`;
            document.getElementById(this.elementId).parentElement.appendChild(container);
        }
        
        // Clear existing inputs
        container.innerHTML = '';
        
        // Add hidden input for each file ID
        allFileIds.forEach(fileId => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `${this.options.fieldName}[]`;
            input.value = fileId;
            container.appendChild(input);
        });
    }

    getPreviewTemplate() {
        return `
            <div class="dz-preview dz-file-preview">
                <div class="dz-image">
                    <img data-dz-thumbnail />
                </div>
                <div class="dz-details">
                    <div class="dz-filename"><span data-dz-name></span></div>
                    <div class="dz-size" data-dz-size></div>
                </div>
                <div class="dz-progress-container">
                    <div class="dz-progress">
                        <span class="dz-upload-progress" style="width: 0%"></span>
                    </div>
                </div>
                <div class="dz-error-message"><span data-dz-errormessage></span></div>
                <div class="dz-success-mark"><i data-feather="check-circle"></i></div>
                <div class="dz-error-mark"><i data-feather="x-circle"></i></div>
                <a class="dz-remove" href="javascript:undefined;" data-dz-remove>
                    <i data-feather="trash-2"></i> Удалить
                </a>
            </div>
        `;
    }

    getFileIconClass(mimeType) {
        // Return Feather icon name based on mime type
        if (!mimeType) {
            return 'file';
        }
        
        if (mimeType.includes('pdf')) {
            return 'file-text';
        }
        if (mimeType.includes('word') || mimeType.includes('document')) {
            return 'file-text';
        }
        if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) {
            return 'file-text';
        }
        if (mimeType.includes('zip') || mimeType.includes('compressed') || mimeType.includes('rar')) {
            return 'archive';
        }
        if (mimeType.includes('video')) {
            return 'video';
        }
        if (mimeType.includes('audio')) {
            return 'music';
        }
        if (mimeType.includes('text')) {
            return 'file-text';
        }
        
        return 'file';
    }

    getUploadedFileIds() {
        return [...this.existingFileIds, ...this.uploadedFileIds];
    }

    removeAllFiles() {
        this.dropzone.removeAllFiles(true);
        this.uploadedFileIds = [];
        this.existingFileIds = [];
        this.updateHiddenInputs();
    }
    };
}
