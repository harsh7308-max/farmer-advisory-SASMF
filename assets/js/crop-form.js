document.addEventListener('DOMContentLoaded', () => {
    const cropForm = document.getElementById('crop-advisory-form');
    if (!cropForm) return;

    // Range Slider Sync
    const sliders = ['nitrogen', 'phosphorus', 'potassium', 'ph'];
    sliders.forEach(id => {
        const slider = document.getElementById(id);
        const display = document.getElementById(`${id}-val`);
        if (slider && display) {
            slider.addEventListener('input', (e) => {
                display.textContent = e.target.value;
                if(id === 'ph') updatePhColor(e.target.value, slider);
            });
            // Initial call
            if(id === 'ph') updatePhColor(slider.value, slider);
        }
    });

    function updatePhColor(val, el) {
        let color = '#74C69D'; // neutral
        if (val < 6.0) color = '#E76F51'; // acidic
        else if (val > 7.5) color = '#90E0EF'; // alkaline
        el.style.accentColor = color;
    }

    // State to District AJAX
    const stateSelect = document.getElementById('state');
    const districtSelect = document.getElementById('district');
    
    if (stateSelect && districtSelect) {
        stateSelect.addEventListener('change', async (e) => {
            const stateId = e.target.value;
            districtSelect.innerHTML = '<option value="">Loading...</option>';
            districtSelect.disabled = true;
            
            try {
                // Mock API Call
                // const data = await apiFetch(`/api/districts?state=${stateId}`);
                await new Promise(r => setTimeout(r, 500)); // simulate delay
                const mockData = [{id:1, name:'District A'}, {id:2, name:'District B'}];
                
                districtSelect.innerHTML = '<option value="">Select District</option>';
                mockData.forEach(d => {
                    districtSelect.innerHTML += `<option value="${d.id}">${d.name}</option>`;
                });
                districtSelect.disabled = false;
            } catch (err) {
                districtSelect.innerHTML = '<option value="">Error loading</option>';
            }
        });
    }

    // Auto-detect season based on month
    const seasonSelect = document.getElementById('season');
    if (seasonSelect && !seasonSelect.value) {
        const month = new Date().getMonth() + 1; // 1-12
        if (month >= 6 && month <= 10) seasonSelect.value = 'Kharif';
        else if (month >= 11 || month <= 3) seasonSelect.value = 'Rabi';
        else seasonSelect.value = 'Zaid';
    }

    // Form Submit
    cropForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = cropForm.querySelector('button[type="submit"]');
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
        
        try {
            const formData = new FormData(cropForm);
            const data = Object.fromEntries(formData.entries());
            
            // Validate
            if(!data.state || !data.district || !data.season) {
                throw new Error("Please fill all required fields");
            }
            
            // Mock API Submit
            // const result = await apiFetch('/api/recommend-crop', { method: 'POST', body: JSON.stringify(data) });
            await new Promise(r => setTimeout(r, 1500));
            
            displayResults([{name: 'Rice', conf: 92}, {name: 'Maize', conf: 85}, {name: 'Jute', conf: 78}]);
            showToast('Recommendation generated successfully!', 'success');
            
        } catch (err) {
            showToast(err.message || 'Failed to generate recommendation', 'error');
        } finally {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    });

    function displayResults(crops) {
        const resultContainer = document.getElementById('crop-results');
        if (!resultContainer) return;
        
        resultContainer.innerHTML = '';
        crops.forEach((crop, index) => {
            resultContainer.innerHTML += `
                <div class="crop-result-card" style="animation-delay: ${index * 0.1}s">
                    <img src="assets/img/crops/${crop.name.toLowerCase()}.jpg" alt="${crop.name}" onerror="this.src='assets/img/placeholder.jpg'">
                    <span class="confidence-badge">${crop.conf}% Match</span>
                    <div class="p-3">
                        <h4 class="mb-2">${crop.name}</h4>
                        <button class="btn btn-sm btn-outline w-100">View Details</button>
                    </div>
                </div>
            `;
        });
        resultContainer.scrollIntoView({ behavior: 'smooth' });
    }
});
