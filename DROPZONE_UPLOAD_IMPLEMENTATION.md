# Dropzone Upload Implementation Guide

## Overview
Implemented immediate file upload with progress bars for task attachments. Files are uploaded to the server as soon as users select or drop them, stored as pending uploads, and finalized when the form is submitted.

---

## Architecture

### **Backend Components**

#### 1. **Model: `PendingFileUpload`**
- Location: `app/Models/PendingFileUpload.php`
- Stores temporary uploaded files with metadata
- Uses Spatie MediaLibrary for file management
- Tracks: user_id, filename, mime_type, file_size, marked_for_deletion

#### 2. **Migration**
- File: `database/migrations/2025_10_17_123426_create_pending_file_uploads_table.php`
- Creates `pending_file_uploads` table with proper indexes
- Includes foreign key to users table

#### 3. **Repository: `FileUploadRepository`**
- Location: `app/Repositories/FileUploadRepository.php`
- Handles database operations for pending uploads
- Methods:
  - `create()` - Create new pending upload
  - `findById()`, `findByIds()` - Retrieve uploads
  - `markForDeletion()` - Mark file for cleanup
  - `delete()` - Permanently remove file
  - `getAbandonedUploads()` - Get old/marked files for cleanup

#### 4. **Service: `FileUploadService`**
- Location: `app/Services/FileUploadService.php`
- Business logic for file operations
- Key methods:
  - `uploadPendingFile()` - Handle immediate upload
  - `markFileForDeletion()` - Mark for deletion
  - `finalizeFiles()` - Move pending files to final model
  - `cleanupAbandonedFiles()` - Remove old files (24hr+)
  - `isImage()` - Check if file is an image
  - `getFileIcon()` - Get icon class for file type

#### 5. **Web Controller: `FileUploadController`**
- Location: `app/Http/Controllers/Api/FileUploadController.php`
- Endpoints (in `routes/web.php`):
  - `POST /files/upload` - Upload single file
  - `DELETE /files/{id}` - Mark file for deletion
  - `GET /files/{id}` - Get file details
- Uses session-based authentication (web middleware)

#### 6. **Cleanup Command**
- Command: `php artisan files:cleanup-pending`
- Location: `app/Console/Commands/CleanupPendingFiles.php`
- Scheduled: Runs hourly via `app/Console/Kernel.php`
- Deletes files older than 24 hours or marked for deletion
- Options: `--hours=24` to customize threshold

---

### **Frontend Components**

#### 1. **JavaScript Handler**
- Location: `public/js/dropzone-upload.js`
- Class: `DropzoneUploadHandler`
- Features:
  - Dropzone.js integration
  - Individual progress bars per file
  - Automatic upload on drop/select
  - Delete functionality
  - Hidden input management
  - Existing file display
  - Material Design Icons for non-images

#### 2. **Blade Component**
- Location: `resources/views/form-inputs/dropzone-upload.blade.php`
- Reusable upload component
- Parameters:
  - `inputName` - Form input name
  - `label` - Field label
  - `required` - Required flag
  - `inputId` - Unique element ID
  - `multiple` - Allow multiple files
  - `files` - Existing files (for edit mode)
  - `maxFileSize` - Max size in MB (null = no limit)
  - `maxFiles` - Max file count (null = no limit)
  - `acceptedFiles` - MIME type filter (null = all)

#### 3. **Styling**
- Integrated in component via `@push('css')`
- Features:
  - Drag-and-drop zone with hover effects
  - File preview cards with thumbnails
  - Animated progress bars (blue → green on success)
  - Delete buttons with hover effects
  - Responsive design
  - Material Design Icons for file types

---

## Integration with Task Form

### **Updated Files**

#### 1. **Task Form** (`resources/views/tasks/form.blade.php`)
- Commented out old `form-inputs.images` component
- Added new `form-inputs.dropzone-upload` component
- Input ID: `task_files_dropzone`

#### 2. **Task Repository** (`app/Repositories/Task/EloquentTaskRepository.php`)
- Added `FileUploadService` import
- Modified `store()` method:
  - Extracts `uploaded_file_ids` from request
  - Calls `FileUploadService::finalizeFiles()` after task creation
  - Maintains backward compatibility with old file uploads
- Modified `update()` method:
  - Same finalization logic as store()
  - Handles both old and new upload methods

#### 3. **Web Routes** (`routes/web.php`)
- Added file upload endpoints with session authentication:
  - `POST /files/upload` → `files.upload`
  - `GET /files/{id}` → `files.show`
  - `DELETE /files/{id}` → `files.destroy`

---

## How It Works

### **Upload Flow**

1. **User selects/drops files**
   - Dropzone immediately uploads each file to `/files/upload`
   - Individual progress bar shows upload status
   - File stored in `PendingFileUpload` model with `pending_files` collection

2. **During upload**
   - Progress bar animates (0% → 100%)
   - Images show thumbnail preview
   - Non-images show Material Design Icons (PDF, Word, Excel, etc.)

3. **After upload**
   - File ID stored in hidden input: `<input name="uploaded_file_ids[]" value="123">`
   - Success checkmark displayed
   - Progress bar hidden
   - Delete button available

4. **User submits form**
   - Only file IDs sent (not files themselves)
   - Backend receives `uploaded_file_ids` array
   - `FileUploadService::finalizeFiles()` called:
     - Copies files from pending to task's media collection
     - Deletes pending upload records

5. **Cleanup (automatic)**
   - Hourly cron job runs `files:cleanup-pending`
   - Deletes pending uploads older than 24 hours
   - Removes files marked for deletion

---

## Usage Examples

### **Basic Usage**
```blade
@include('form-inputs.dropzone-upload', [
    'inputName' => 'task_files',
    'label' => 'Вложения',
    'inputId' => 'task_files_dropzone',
    'files' => isset($task) ? $task->getMedia('tasks') : [],
])
```

### **With Limits**
```blade
@include('form-inputs.dropzone-upload', [
    'inputName' => 'documents',
    'label' => 'Документы',
    'inputId' => 'document_upload',
    'maxFileSize' => 50, // 50MB max
    'maxFiles' => 10, // Max 10 files
    'acceptedFiles' => 'application/pdf,.doc,.docx', // PDFs and Word only
    'files' => [],
])
```

### **Images Only**
```blade
@include('form-inputs.dropzone-upload', [
    'inputName' => 'photos',
    'label' => 'Фотографии',
    'inputId' => 'photo_upload',
    'acceptedFiles' => 'image/*',
    'files' => [],
])
```

---

## Manual Cleanup

Run cleanup command manually:
```bash
# Delete files older than 24 hours (default)
php artisan files:cleanup-pending

# Custom threshold (e.g., 48 hours)
php artisan files:cleanup-pending --hours=48
```

---

## Testing Checklist

### **New Task**
- [ ] Drop files into upload zone
- [ ] Verify progress bars show for each file
- [ ] Check images show thumbnails
- [ ] Check non-images show appropriate icons
- [ ] Verify delete button removes file
- [ ] Submit form and verify files attached to task

### **Edit Task**
- [ ] Existing files displayed in dropzone
- [ ] Can delete existing files
- [ ] Can add new files
- [ ] Submit and verify all files saved correctly

### **Edge Cases**
- [ ] Large files (test progress bar)
- [ ] Multiple simultaneous uploads
- [ ] Network interruption during upload
- [ ] Delete file before form submit
- [ ] Abandon form without submitting (verify cleanup after 24hrs)

### **Authentication & Security**
- [ ] Upload requires authentication (session-based)
- [ ] Cannot delete other users' pending files
- [ ] CSRF token validation working
- [ ] Uses web routes (not API routes) for seamless session auth

---

## File Type Icons

The component uses Material Design Icons:
- **PDF**: `mdi-file-pdf-box`
- **Word**: `mdi-file-word`
- **Excel**: `mdi-file-excel`
- **ZIP/RAR**: `mdi-folder-zip`
- **Video**: `mdi-file-video`
- **Audio**: `mdi-file-music`
- **Text**: `mdi-file-document-outline`
- **Default**: `mdi-file-document`

---

## Troubleshooting

### **Files not uploading**
1. Check browser console for errors
2. Verify CSRF token present in page meta tags
3. Check user is authenticated
4. Verify `storage/app/public` is writable

### **Files not finalizing**
1. Check `EloquentTaskRepository` has `FileUploadService` import
2. Verify `uploaded_file_ids` in form data
3. Check Laravel logs for service errors

### **Cleanup not running**
1. Verify cron/scheduler running: `php artisan schedule:work`
2. Check `app/Console/Kernel.php` includes cleanup command
3. Run manually to test: `php artisan files:cleanup-pending`

### **Old upload still works**
Yes! The implementation maintains backward compatibility. If you uncomment the old `form-inputs.images` component, traditional form submission uploads still work.

---

## Future Enhancements

Consider implementing:
1. **Chunk uploads** for very large files (>100MB)
2. **Client-side image compression** before upload
3. **Drag-and-drop reordering** of uploaded files
4. **Folder uploads** support
5. **Upload resume** after network failure
6. **Virus scanning** integration
7. **CDN integration** for faster delivery

---

## Database Schema

```sql
CREATE TABLE pending_file_uploads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(255) NULL,
    file_size BIGINT UNSIGNED NULL,
    marked_for_deletion BOOLEAN DEFAULT FALSE,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (created_at, marked_for_deletion)
);
```

---

## API Response Format

### **Upload Success**
```json
{
    "success": true,
    "id": 123,
    "filename": "abc123.jpg",
    "original_filename": "vacation.jpg",
    "mime_type": "image/jpeg",
    "size": 1024000,
    "url": "http://localhost/storage/123/abc123.jpg",
    "is_image": true,
    "preview_url": "http://localhost/storage/123/abc123.jpg"
}
```

### **Upload Error**
```json
{
    "success": false,
    "error": "Ошибка загрузки файла"
}
```

### **Delete Success**
```json
{
    "success": true,
    "message": "Файл помечен для удаления"
}
```

---

## Notes

- Files stored in `storage/app/public` via MediaLibrary
- Pending files use `pending_files` collection
- Final files use `tasks` collection (existing)
- No file size/type limits by default (configure as needed)
- CSRF protection via Sanctum for API routes
- Session-based authentication (not token-based)
