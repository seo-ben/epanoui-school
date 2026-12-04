<script src="./assets/plugins/aos/aos.js"></script>
<script src="./assets/plugins/bootstrap/bootstrap.min.js"></script>
<script src="./assets/plugins/google-map/gmap.js"></script>
<script src="./assets/plugins/jQuery/jquery.min.js"></script>
<script src="./assets/plugins/mixitup/mixitup.min.js"></script>
<script src="./assets/plugins/slick/slick.min.js"></script>
<script src="./assets/plugins/venobox/venobox.min.js"></script>
<script src="./assets/js/script.js"></script>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCcABaamniA6OL5YvYSpB3pFMNrXwXnLwU&libraries=places"></script>
 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
 <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/2.11.8/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>



<style>
.side-navigation {
  position: fixed;
  top: 0;
  right: -50%;
  width: 50%;
  height: 100%;
  background-color: #f8f9fa;
  box-shadow: -2px 0 5px rgba(0, 0, 0, 0.5);
  z-index: 1000;
  transition: right 0.3s ease-in-out; 
}

.side-navigation ul {
  list-style-type: none;
  padding: 10px;
  margin: 0;
}

.side-navigation .nav-item {
  padding: 15px 0;
}

.side-navigation .nav-link {
  text-align: left;
  display: block;
  font-size: 18px;
  color: #333;
  text-decoration: none;
  padding: 10px 20px;
}

.side-navigation .nav-link:hover {
  background-color: #e9ecef;
}

#overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  z-index: 999;
}

.side-navigation.active {
  right: 0;
}

#overlay.active {
  display: block; 
}

@media (min-width: 992px) {
  .navbar-toggler {
    display: none;
  }
  
  .side-navigation {
    display: none;
  }
  
  #overlay {
    display: none; 
  }
}
</style>


<script>
  const sideNav = document.getElementById('sideNav');
  const overlay = document.getElementById('overlay');
  const navbarToggler = document.querySelector('.navbar-toggler');

  function openNav() {
    sideNav.classList.add('active');
    overlay.classList.add('active');
  }

  function closeNav() {
    sideNav.classList.remove('active');
    overlay.classList.remove('active');
  }

  navbarToggler.addEventListener('click', openNav);

  overlay.addEventListener('click', closeNav);
</script>

