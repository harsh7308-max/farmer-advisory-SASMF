document.addEventListener('DOMContentLoaded', () => {
    const dropArea = document.getElementById('pest-drop-area');
    const fileInput = document.getElementById('pest-image-input');
    const previewArea = document.getElementById('image-preview-area');
    const previewImg = document.getElementById('preview-image');
    const uploadForm = document.getElementById('pest-upload-form');
    
    if (!dropArea || !fileInput) return;

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, () => dropArea.classList.add('dragover'), false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, () => dropArea.classList.remove('dragover'), false);
    });

    dropArea.addEventListener('drop', handleDrop, false);
    dropArea.addEventListener('click', () => fileInput.click());
    
    fileInput.addEventListener('change', function() {
        handleFiles(this.files);
    });

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        handleFiles(files);
    }

    function handleFiles(files) {
        if (files.length === 0) return;
        
        const file = files[0];
        
        // Validate
        const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            showToast('Please upload a valid image file (JPG, PNG, WEBP)', 'error');
            return;
        }
        
        if (file.size > 10 * 1024 * 1024) {
            showToast('File size must be less than 10MB', 'error');
            return;
        }

        // Preview
        const reader = new FileReader();
        reader.readAsDataURL(file);
        reader.onloadend = function() {
            previewImg.src = reader.result;
            dropArea.style.display = 'none';
            previewArea.style.display = 'block';
        }
    }

    document.getElementById('reset-upload')?.addEventListener('click', () => {
        fileInput.value = '';
        dropArea.style.display = 'block';
        previewArea.style.display = 'none';
        document.getElementById('analysis-result').style.display = 'none';
    });

    uploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        if (!fileInput.files.length) {
            showToast('Please select an image first', 'error');
            return;
        }

        const submitBtn = uploadForm.querySelector('button[type="submit"]');
        const progressBar = document.getElementById('upload-progress');
        const progressInner = progressBar.querySelector('.progress-bar-inner');
        
        submitBtn.disabled = true;
        progressBar.style.display = 'block';
        
        // Simulate progress
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 15;
            if (progress > 90) progress = 90;
            progressInner.style.width = `${progress}%`;
        }, 300);

        try {
            const formData = new FormData(uploadForm);
            // const result = await apiFetch('/api/detect-pest', { method: 'POST', body: formData, headers: {'X-CSRF-TOKEN': ... }});
            // Omit Content-Type to let browser set boundary for FormData
            
            await new Promise(r => setTimeout(r, 2000)); // simulate delay
            
            clearInterval(interval);
            progressInner.style.width = '100%';
            
            setTimeout(() => {
                progressBar.style.display = 'none';
                progressInner.style.width = '0%';
                showResults({
                    disease: 'Tomato Blight',
                    confidence: 96,
                    treatments: [
                        'Remove infected leaves immediately',
                        'Apply copper-based fungicide',
                        'Ensure proper air circulation'
                    ]
                });
            }, 500);

        } catch (err) {
            clearInterval(interval);
            progressBar.style.display = 'none';
            showToast('Failed to analyze image', 'error');
            submitBtn.disabled = false;
        }
    });

    function showResults(data) {
        const resultArea = document.getElementById('analysis-result');
        const treatmentList = document.getElementById('treatment-list');
        
        document.getElementById('disease-name').textContent = data.disease;
        document.getElementById('disease-confidence').textContent = `${data.confidence}% Match`;
        
        treatmentList.innerHTML = '';
        data.treatments.forEach(step => {
            treatmentList.innerHTML += `<li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>${step}</li>`;
        });
        
        resultArea.style.display = 'block';
        resultArea.scrollIntoView({ behavior: 'smooth' });
        uploadForm.querySelector('button[type="submit"]').disabled = false;
    }
});
