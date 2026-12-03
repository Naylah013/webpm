
<!-- FOOTER START -->
<div class="container-fluid pt-4 px-4">
    <div class="bg-light rounded-top p-4">
        <div class="row">
            <div class="col-12 text-center">
                Made By Pusat Pengembangan dan Penjaminan Mutu (P4M).
            </div>
        </div>
    </div>
</div>
<!-- FOOTER END -->

</div>
<!-- CONTENT END -->

<!-- BACK TO TOP -->
<a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top">
    <i class="bi bi-arrow-up"></i>
</a>

</div>

<!-- JAVASCRIPT LIBRARIES -->
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="lib/chart/chart.min.js"></script>
<script src="lib/easing/easing.min.js"></script>
<script src="lib/waypoints/waypoints.min.js"></script>
<script src="lib/owlcarousel/owl.carousel.min.js"></script>
<script src="lib/tempusdominus/js/moment.min.js"></script>
<script src="lib/tempusdominus/js/moment-timezone.min.js"></script>
<script src="lib/tempusdominus/js/tempusdominus-bootstrap-4.min.js"></script>

<!-- TEMPLATE JAVASCRIPT -->
<script src="js/main.js"></script>

<!-- KELOLA PROGRAM TOGGLE -->
<script>
function toggleProgramMenu(event) {
    event.preventDefault();

    const link = event.currentTarget;
    const dropdown = link.closest('.nav-item.dropdown');
    const menu = dropdown.querySelector('.dropdown-menu');

    const isOpen = dropdown.classList.contains('show');

    dropdown.classList.toggle('show', !isOpen);
    menu.classList.toggle('show', !isOpen);

    link.setAttribute('aria-expanded', !isOpen);
}
</script>

</body>
</html>
