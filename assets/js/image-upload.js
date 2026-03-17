// Luxury Salon Image Upload Handler

class ImageUploader {
    constructor(options = {}) {
        this.options = {
            maxSize: 5 * 1024 * 1024, // 5MB
            allowedTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            maxWidth: 1920,
            maxHeight: 1080,
            quality: 0.8,
            ...options
        };
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.createUploadUI();
    }
    
    setupEventListeners() {
        // Handle file input changes
        document.addEventListener('change', (e) => {
            if (e.target.matches('input[type="file"][accept*="image"]')) {
                this.handleFileSelect(e.target);
            }
        });
        
        // Handle drag and drop
        document.addEventListener('dragover', (e) => {
            if (e.target.matches('.drop-zone, [data-drop-zone]')) {
                e.preventDefault();
                e.target.classList.add('dragover');
            }
        });
        
        document.addEventListener('dragleave', (e) => {
            if (e.target.matches('.drop-zone, [data-drop-zone]')) {
                e.preventDefault();
                e.target.classList.remove('dragover');
            }
        });
        
        document.addEventListener('drop', (e) => {
            if (e.target.matches('.drop-zone, [data-drop-zone]')) {
                e.preventDefault();
                e.target.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    this.handleFiles(files, e.target);
                }
            }
        });
    }
    
    createUploadUI() {
        // Create drop zone markup if not exists
        const dropZones = document.querySelectorAll('[data-drop-zone]');
        dropZones.forEach(zone => {
            if (!zone.querySelector('.drop-zone-content')) {
                zone.innerHTML = `
                    <div class="drop-zone-content">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Drag & drop images here</p>
                        <p class="small">or click to browse</p>
                        <input type="file" accept="image/*" multiple style="display: none;">
                    </div>
                    <div class="preview-container"></div>
                `;
                
                zone.querySelector('.drop-zone-content').addEventListener('click', () => {
                    zone.querySelector('input[type="file"]').click();
                });
            }
        });
    }
    
    async handleFileSelect(input) {
        const files = input.files;
        const dropZone = input.closest('[data-drop-zone]') || input.closest('.drop-zone');
        
        if (files.length > 0) {
            await this.handleFiles(files, dropZone);
        }
    }
    
    async handleFiles(files, targetElement) {
        const previewContainer = targetElement?.querySelector('.preview-container') || 
                               document.createElement('div');
        
        // Clear previous previews if single file upload
        if (!targetElement?.dataset.multiple) {
            previewContainer.innerHTML = '';
        }
        
        for (const file of files) {
            try {
                // Validate file
                const validation = this.validateFile(file);
                if (!validation.valid) {
                    this.showError(validation.message);
                    continue;
                }
                
                // Create preview
                const preview = await this.createPreview(file);
                previewContainer.appendChild(preview);
                
                // Process image (resize, compress)
                const processedImage = await this.processImage(file);
                
                // Store processed image data
                preview.dataset.processed = URL.createObjectURL(processedImage);
                preview.dataset.filename = file.name;
                preview.dataset.filesize = processedImage.size;
                
            } catch (error) {
                console.error('Error processing file:', error);
                this.showError(`Failed to process ${file.name}`);
            }
        }
        
        // Dispatch custom event for other components
        const event = new CustomEvent('imagesUploaded', {
            detail: { files: Array.from(files) }
        });
        document.dispatchEvent(event);
    }
    
    validateFile(file) {
        // Check file type
        if (!this.options.allowedTypes.includes(file.type)) {
            return {
                valid: false,
                message: `Invalid file type: ${file.type}. Allowed: ${this.options.allowedTypes.join(', ')}`
            };
        }
        
        // Check file size
        if (file.size > this.options.maxSize) {
            const maxSizeMB = this.options.maxSize / (1024 * 1024);
            return {
                valid: false,
                message: `File too large: ${(file.size / (1024 * 1024)).toFixed(2)}MB. Max: ${maxSizeMB}MB`
            };
        }
        
        return { valid: true };
    }
    
    async createPreview(file) {
        return new Promise((resolve) => {
            const reader = new FileReader();
            
            reader.onload = (e) => {
                const preview = document.createElement('div');
                preview.className = 'image-preview';
                preview.innerHTML = `
                    <img src="${e.target.result}" alt="${file.name}">
                    <div class="preview-overlay">
                        <button class="btn-remove" title="Remove">
                            <i class="fas fa-times"></i>
                        </button>
                        <div class="file-info">
                            <span class="filename">${file.name}</span>
                            <span class="filesize">${this.formatFileSize(file.size)}</span>
                        </div>
                    </div>
                `;
                
                // Add remove button functionality
                preview.querySelector('.btn-remove').addEventListener('click', (e) => {
                    e.stopPropagation();
                    preview.remove();
                });
                
                resolve(preview);
            };
            
            reader.readAsDataURL(file);
        });
    }
    
    async processImage(file) {
        return new Promise((resolve) => {
            const img = new Image();
            const reader = new FileReader();
            
            reader.onload = (e) => {
                img.src = e.target.result;
                
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    
                    // Calculate new dimensions
                    let width = img.width;
                    let height = img.height;
                    
                    if (width > this.options.maxWidth || height > this.options.maxHeight) {
                        const ratio = Math.min(
                            this.options.maxWidth / width,
                            this.options.maxHeight / height
                        );
                        width = Math.floor(width * ratio);
                        height = Math.floor(height * ratio);
                    }
                    
                    canvas.width = width;
                    canvas.height = height;
                    
                    // Draw resized image
                    ctx.drawImage(img, 0, 0, width, height);
                    
                    // Convert to blob with compression
                    canvas.toBlob((blob) => {
                        resolve(blob);
                    }, file.type, this.options.quality);
                };
            };
            
            reader.readAsDataURL(file);
        });
    }
    
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    showError(message) {
        // Use existing toast system or create one
        if (typeof window.showToast === 'function') {
            window.showToast(message, 'error');
        } else {
            alert(message);
        }
    }
    
    // Public methods
    async uploadImages(endpoint, formData = new FormData()) {
        const previews = document.querySelectorAll('.image-preview[data-processed]');
        
        for (const preview of previews) {
            const response = await fetch(preview.dataset.processed);
            const blob = await response.blob();
            const file = new File([blob], preview.dataset.filename, { type: blob.type });
            formData.append('images[]', file);
        }
        
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });
            
            return await response.json();
        } catch (error) {
            throw new Error(`Upload failed: ${error.message}`);
        }
    }
    
    clearPreviews(container = null) {
        const target = container || document;
        target.querySelectorAll('.image-preview').forEach(preview => preview.remove());
    }
    
    getUploadedFiles() {
        const previews = document.querySelectorAll('.image-preview[data-processed]');
        return Array.from(previews).map(preview => ({
            filename: preview.dataset.filename,
            size: preview.dataset.filesize,
            url: preview.dataset.processed
        }));
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.imageUploader = new ImageUploader();
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ImageUploader;
}