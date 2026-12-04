    
    <script src="./assets/js/jquery.min.js"></script>
    <script src="./assets/vendor/global/global.min.js"></script>
	<script src="./assets/vendor/bootstrap-select/dist/js/bootstrap-select.min.js"></script>
    <script src="./assets/js/bootstrap.bundle.js"></script>
	<script src="./assets/js/custom.min.js"></script>
    <script src="./assets/js/dlabnav-init.js"></script>

		
    <!-- Chart ChartJS plugin files -->
    <script src="./assets/vendor/chart.js/Chart.bundle.min.js"></script>
	
	<!-- Chart piety plugin files -->
    <script src="./assets/vendor/peity/jquery.peity.min.js"></script>
	
	<!-- Chart sparkline plugin files -->
    <script src="./assets/vendor/jquery-sparkline/jquery.sparkline.min.js"></script>
	
		<!-- Demo scripts -->
    <script src="./assets/js/dashboard/dashboard-3.js"></script>
    <script src="./assets/js/bootstrap.bundle.js"></script>
	
	<!-- Svganimation scripts -->
    <script src="./assets/vendor/svganimation/vivus.min.js"></script>
    <script src="./assets/vendor/svganimation/svg.animation.js"></script>
    <!-- <script src="./assets/js/styleSwitcher.js"></script> -->

	<!-- Datatable -->
    <script src="./assets/vendor/datatables/js/jquery.dataTables.min.js"></script>
    <script src="./assets/js/plugins-init/datatables.init.js"></script>

    <!-- pickdate -->
    <script src="./assets/vendor/pickadate/picker.js"></script>
    <script src="./assets/vendor/pickadate/picker.time.js"></script>
    <script src="./assets/vendor/pickadate/picker.date.js"></script>
	
	<!-- Pickdate -->
    <script src="./assets/js/plugins-init/pickadate-init.js"></script>


    <script src="./assets/vendor/summernote/js/summernote.min.js"></script>
        <!-- Summernote init -->
    <script src="./assets/js/plugins-init/summernote-init.js"></script>

    <script src="./assets/vendor/styleSwitcher/sweetalert2.min.js"></script>
    <script src="./assets/vendor/toastr/js/toastr.min.js"></script>
    <script src="./assets/vendor/select2/js/select2.full.min.js"></script>
    <script src="./assets/js/plugins-init/select2-init.js"></script>

    <script>
        function getClassOrder(className) {
        // Définir l'ordre des niveaux
            const levelOrder = {
                '6è': 1,
                '5è': 2,
                '4è': 3,
                '3è': 4,
                '2nd': 5,
                '1èr': 6,
                'Tle': 7
            };

            // Définir l'ordre des séries
            const seriesOrder = {
                'S': 1,
                'L': 2
            };

            // Extraire le niveau (6è, 5è, etc.)
            const level = className.match(/^(6è|5è|4è|3è|2nd|1èr|Tle)/)[0];
            
            // Extraire la série (S ou L) si elle existe
            const hasSeries = className.includes('S') || className.includes('L');
            const series = hasSeries ? (className.includes('S') ? 'S' : 'L') : '';
            
            // Extraire la lettre de la classe (A, B, C, D) si elle existe
            const letter = className.match(/[A-D]$/)?.[0] || '';

            // Calculer la valeur de tri
            let orderValue = levelOrder[level] * 1000;
            if (series) {
                orderValue += seriesOrder[series] * 100;
            }
            if (letter) {
                orderValue += letter.charCodeAt(0) - 64; // A=1, B=2, etc.
            }

            return orderValue;
        }

        // Fonction pour trier un tableau de classes
        function sortClasses(classes) {
            return classes.sort((a, b) => getClassOrder(a) - getClassOrder(b));
        }

        // Exemple d'utilisation avec des options HTML
        function sortClassOptions(selectElement) {
            const options = Array.from(selectElement.options)
                .filter(option => option.value !== 'select');
            
            const sortedValues = sortClasses(options.map(opt => opt.value));
            
            // Recréer les options dans l'ordre
            const fragment = document.createDocumentFragment();
            
            // Ajouter l'option "select" en premier
            const selectOption = document.createElement('option');
            selectOption.selected = true;
            selectOption.disabled = true;
            selectOption.textContent = 'select';
            fragment.appendChild(selectOption);
            
            // Ajouter les autres options triées
            sortedValues.forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;
                fragment.appendChild(option);
            });
            
            // Vider et remplir le select
            while (selectElement.firstChild) {
                selectElement.removeChild(selectElement.firstChild);
            }
            selectElement.appendChild(fragment);
        }
        
        
        // Dark Mode Toggle
        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
            const isDarkMode = document.body.classList.contains('dark-mode');
            localStorage.setItem('theme', isDarkMode ? 'dark' : 'light');
        }

        // Initialize Theme
        (function() {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
            }
        })();
    </script>
