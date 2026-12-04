<div class="card">
    <div class="card-body">
        <form id="testForm" method="POST">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="niveau" class="form-label">Niveau</label>
                    <select class="form-select" id="niveau" name="niveau_id" required>
                        <option value="">Sélectionner un niveau</option>
                        <?php
                        $stmt = $con->query("SELECT * FROM nivaux ORDER BY id");
                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            echo "<option value='{$row['id']}'>{$row['type_niveau']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="classe" class="form-label">Classe</label>
                    <select class="form-select" id="classe" name="classe_id" required disabled>
                        <option value="">Sélectionner une classe</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="matiere" class="form-label">Matière</label>
                    <select class="form-select" id="matiere" name="matiere_id" required disabled>
                        <option value="">Sélectionner une matière</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="numero_test" class="form-label">Numéro du Test</label>
                    <input type="number" class="form-control" id="numero_test" name="numero_test" readonly>
                </div>
            </div>

            <div id="studentsList" class="mt-4">
                <!-- La liste des élèves sera chargée ici dynamiquement -->
            </div>

            <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer les notes</button>
            </div>
        </form>
    </div>
</div>