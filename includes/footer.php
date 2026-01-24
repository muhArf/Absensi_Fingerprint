        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('show');
        }
        
        // Initialize DataTables
        $(document).ready(function() {
            $('#dataTable').DataTable({
                "pageLength": 10,
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json"
                }
            });
        });
        
        // Update clock every second
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID');
            document.querySelector('.bi-clock').parentElement.innerHTML = 
                `<i class="bi bi-clock"></i> ${timeString}`;
        }
        setInterval(updateClock, 1000);
        
        // Auto refresh attendance every 10 seconds
        setInterval(function() {
            if (window.location.pathname.includes('index.php')) {
                location.reload();
            }
        }, 10000);
    </script>
</body>
</html>