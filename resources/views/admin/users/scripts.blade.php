@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const userSearch = document.getElementById('userSearch');
    const roleFilter = document.getElementById('roleFilter');
    const emailFilter = document.getElementById('emailFilter');
    const banFilter = document.getElementById('banFilter');
    const sortField = document.getElementById('sortField');
    const sortOrder = document.getElementById('sortOrder');
    const applyFiltersBtn = document.getElementById('applyFilters');
    const refreshBtn = document.getElementById('refreshUsers');
    
    // Handle user search
    userSearch.addEventListener('input', debounce(function() {
        applyFilters();
    }, 500));
    
    // Apply filters button
    applyFiltersBtn.addEventListener('click', function() {
        applyFilters();
    });
    
    // Refresh button
    refreshBtn.addEventListener('click', function() {
        refreshBtn.disabled = true;
        refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span class="hidden sm:inline ml-2">Loading...</span>';
        window.location.href = "{{ route('admin.users.index') }}";
    });
    
    // Apply filters and update table
    function applyFilters() {
        const params = new URLSearchParams();
        
        if (userSearch.value.trim()) {
            params.append('search', userSearch.value.trim());
        }
        
        if (roleFilter.value) {
            params.append('role', roleFilter.value);
        }
        
        if (emailFilter.value) {
            params.append('email_status', emailFilter.value);
        }
        
        if (banFilter.value) {
            params.append('ban_status', banFilter.value);
        }
        
        if (sortField.value) {
            params.append('sort', sortField.value);
        }
        
        if (sortOrder.value) {
            params.append('order', sortOrder.value);
        }
        
        // Navigate to filtered URL
        window.location.href = "{{ route('admin.users.index') }}" + (params.toString() ? '?' + params.toString() : '');
    }
    
    // Set filters from URL params
    function setFiltersFromURL() {
        const params = new URLSearchParams(window.location.search);
        
        if (params.has('search')) {
            userSearch.value = params.get('search');
        }
        
        if (params.has('role')) {
            roleFilter.value = params.get('role');
        }
        
        if (params.has('email_status')) {
            emailFilter.value = params.get('email_status');
        }
        
        if (params.has('ban_status')) {
            banFilter.value = params.get('ban_status');
        }
        
        if (params.has('sort')) {
            sortField.value = params.get('sort');
        }
        
        if (params.has('order')) {
            sortOrder.value = params.get('order');
        }
    }
    
    // Debounce helper
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                func.apply(context, args);
            }, wait);
        };
    }
    
    // Initialize filters from URL
    setFiltersFromURL();
});
</script>
@endsection