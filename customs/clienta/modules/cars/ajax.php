<h1>Voitures Client A</h1>
<div id="data-containerA"></div>
<script>
    $.getJSON('/data/cars.json', function(data) {
        console.log(data);
        $.each(data, function(index, car) {
            if (car.customer == "clienta") {
                // Convertir le timestamp en une date lisible
                const date = new Date(car.year * 1000);
                const formattedDate = date.getFullYear();
                
                // Calculer l'âge de la voiture
                const currentYear = new Date().getFullYear();
                const carAge = currentYear - formattedDate;
                
                // Déterminer la couleur selon l'âge
                let ageColor = '';
                if (carAge > 10) {
                    ageColor = 'background-color: #ffcccc; color: #cc0000;'; // Rouge clair avec texte rouge foncé
                } else if (carAge < 2) {
                    ageColor = 'background-color: #ccffcc; color: #006600;'; // Vert clair avec texte vert foncé
                }

                $("#data-containerA").append(
                    "<li style='" + ageColor + " padding: 5px; margin: 2px;'>" + 
                    car.modelName + " " + car.brand + " " + formattedDate + " " + car.power + "cv " +
                    "<button class='loadDetails' data-id='" + car.id + "'>En savoir plus</button>" +
                    "</li>"
                );
            }
        });
    });
</script>