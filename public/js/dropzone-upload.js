/**
 * Dropzone Upload Handler with Progress Bars
 * Handles immediate file upload with individual progress tracking
 */

class DropzoneUploadHandler {
    constructor(elementId, options = {}) {
        this.elementId = elementId;
        this.options = {
            uploadUrl: options.uploadUrl || '/api/files/upload',
            deleteUrl: options.deleteUrl || '/api/files',
            maxFileSize: options.maxFileSize || null, // null = no limit
            maxFiles: options.maxFiles || null, // null = no limit
            acceptedFiles: options.acceptedFiles || null, // null = all files
            existingFiles: options.existingFiles || [],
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
            addRemoveLinks: true,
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
            
            init: function() {
                const dz = this;
                
                // Load existing files
                if (this.options.existingFiles && this.options.existingFiles.length > 0) {
                    this.options.existingFiles.forEach(file => {
                        const mockFile = {
                            name: file.original_filename || file.filename,
                            size: file.size,
                            id: file.id,
                            url: file.url,
                            preview_url: file.preview_url,
                            is_image: file.is_image,
                            type: file.mime_type,
                            status: Dropzone.SUCCESS,
                            accepted: true
                        };
                        
                        dz.emit('addedfile', mockFile);
                        
                        // Add thumbnail for images
                        if (file.is_image && file.preview_url) {
                            dz.emit('thumbnail', mockFile, file.preview_url);
                        } else {
                            // Add file icon using Material Design Icons
                            const iconClass = this.getFileIconClass(file.mime_type);
                            mockFile.previewElement.querySelector('.dz-image').innerHTML = 
                                `<i class="mdi ${iconClass}" style="font-size: 48px; color: #6c757d;"></i>`;
                        }
                        
                        dz.emit('complete', mockFile);
                        dz.files.push(mockFile);
                        
                        // Store existing file ID
                        this.options.existingFileIds.push(file.id);
                        this.updateHiddenInputs();
                    });
                }
            }.bind(this),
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
                const iconClass = this.getFileIconClass(file.type);
                const imageElement = file.previewElement.querySelector('.dz-image');
                if (imageElement) {
                    imageElement.innerHTML = `<i class="mdi ${iconClass}" style="font-size: 48px; color: #6c757d;"></i>`;
                }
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
                    const iconClass = this.getFileIconClass(response.mime_type);
                    const imageElement = file.previewElement.querySelector('.dz-image');
                    if (imageElement) {
                        imageElement.innerHTML = `<i class="mdi ${iconClass}" style="font-size: 48px; color: #6c757d;"></i>`;
                    }
                }
                
                // Add to uploaded files array
                this.uploadedFileIds.push(response.id);
                this.updateHiddenInputs();
                
                if (this.options.onSuccess) {
                    this.options.onSuccess(file, response);
                }
            }
        });

        // Error handler
        this.dropzone.on('error', (file, errorMessage, xhr) => {
            console.error('Upload error:', errorMessage);
            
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
            input.name = 'uploaded_file_ids[]';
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
                <div class="dz-success-mark"><i class="mdi mdi-check-circle"></i></div>
                <div class="dz-error-mark"><i class="mdi mdi-close-circle"></i></div>
                <a class="dz-remove" href="javascript:undefined;" data-dz-remove>
                    <i class="mdi mdi-delete"></i> Удалить
                </a>
            </div>
        `;
    }

    getFileIconClass(mimeType) {
        // Return Material Design Icon class based on mime type
        if (!mimeType) {
            return 'mdi-file-document';
        }
        
        if (mimeType.includes('pdf')) {
            return 'mdi-file-pdf-box';
        }
        if (mimeType.includes('word') || mimeType.includes('document')) {
            return 'mdi-file-word';
        }
        if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) {
            return 'mdi-file-excel';
        }
        if (mimeType.includes('zip') || mimeType.includes('compressed') || mimeType.includes('rar')) {
            return 'mdi-folder-zip';
        }
        if (mimeType.includes('video')) {
            return 'mdi-file-video';
        }
        if (mimeType.includes('audio')) {
            return 'mdi-file-music';
        }
        if (mimeType.includes('text')) {
            return 'mdi-file-document-outline';
        }
        
        return 'mdi-file-document';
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
}

// Make it globally accessible
window.DropzoneUploadHandler = DropzoneUploadHandler;
