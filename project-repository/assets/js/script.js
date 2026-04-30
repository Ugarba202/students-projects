// =============================================
// Student Project Repository — Main JavaScript
// =============================================

document.addEventListener('DOMContentLoaded', function() {
    
    // ---- Duplication Detection (Upload & Edit pages) ----
    const titleInput = document.getElementById('title');
    const abstractInput = document.getElementById('abstract');
    const warningDiv = document.getElementById('duplicateWarning');
    
    if (titleInput && warningDiv) {
        let debounceTimer;
        
        function checkDuplicates() {
            const title = titleInput.value.trim();
            const abstract = abstractInput ? abstractInput.value.trim() : '';
            
            if (title.length < 5) {
                warningDiv.classList.add('d-none');
                warningDiv.innerHTML = '';
                return;
            }
            
            const formData = new FormData();
            formData.append('title', title);
            formData.append('abstract', abstract);
            
            fetch('/project-repository/actions/check_duplicate.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.duplicates && data.duplicates.length > 0) {
                    let alertClass = 'alert-success';
                    let icon = 'bi-check-circle';
                    let heading = 'Safe to proceed';
                    
                    if (data.level === 'danger') {
                        alertClass = 'alert-danger';
                        icon = 'bi-exclamation-triangle-fill';
                        heading = '⚠️ High Duplication Risk (' + data.maxScore + '%)';
                    } else if (data.level === 'warning') {
                        alertClass = 'alert-warning';
                        icon = 'bi-exclamation-circle';
                        heading = 'Moderate Similarity (' + data.maxScore + '%)';
                    }
                    
                    let html = '<div class="alert ' + alertClass + ' mb-3">';
                    html += '<h6 class="alert-heading fw-bold"><i class="bi ' + icon + ' me-2"></i>' + heading + '</h6>';
                    html += '<p class="mb-2 small">Similar projects found:</p><ul class="mb-0 small">';
                    
                    data.duplicates.forEach(function(d) {
                        let badgeColor = d.score >= 60 ? 'danger' : (d.score >= 30 ? 'warning' : 'success');
                        html += '<li>' + d.title + ' <span class="badge bg-' + badgeColor + '">' + d.score + '%</span></li>';
                    });
                    
                    html += '</ul></div>';
                    warningDiv.innerHTML = html;
                    warningDiv.classList.remove('d-none');
                } else {
                    warningDiv.classList.add('d-none');
                    warningDiv.innerHTML = '';
                }
            })
            .catch(err => console.error('Duplicate check error:', err));
        }
        
        titleInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(checkDuplicates, 600);
        });
        
        if (abstractInput) {
            abstractInput.addEventListener('blur', checkDuplicates);
        }
    }
    
    // ---- Search Auto-Suggest ----
    const searchInput = document.getElementById('searchInput');
    const suggestionsDiv = document.getElementById('suggestionsDropdown');
    
    if (searchInput && suggestionsDiv) {
        let suggestTimer;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(suggestTimer);
            const q = this.value.trim();
            
            if (q.length < 2) {
                suggestionsDiv.classList.add('d-none');
                return;
            }
            
            suggestTimer = setTimeout(function() {
                fetch('/project-repository/actions/search_suggest.php?q=' + encodeURIComponent(q))
                .then(res => res.json())
                .then(data => {
                    if (data.suggestions && data.suggestions.length > 0) {
                        let html = '';
                        data.suggestions.forEach(function(s) {
                            html += '<div class="suggestion-item" data-value="' + s.replace(/"/g, '&quot;') + '">';
                            html += '<i class="bi bi-search me-2 text-muted"></i>' + s;
                            html += '</div>';
                        });
                        suggestionsDiv.innerHTML = html;
                        suggestionsDiv.classList.remove('d-none');
                        
                        // Handle click
                        suggestionsDiv.querySelectorAll('.suggestion-item').forEach(function(item) {
                            item.addEventListener('click', function() {
                                searchInput.value = this.dataset.value;
                                suggestionsDiv.classList.add('d-none');
                                document.getElementById('searchForm').submit();
                            });
                        });
                    } else {
                        suggestionsDiv.classList.add('d-none');
                    }
                })
                .catch(err => console.error('Suggest error:', err));
            }, 300);
        });
        
        // Close suggestions on outside click
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
                suggestionsDiv.classList.add('d-none');
            }
        });
    }
    
    // ---- Auto-dismiss alerts after 8s ----
    document.querySelectorAll('.alert-dismissible').forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 8000);
    });
});
