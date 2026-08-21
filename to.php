<?php
$sampleSubjects = [
                ['Mathematics', 'MATH-AL', 'A-Level', '#1e40af'],
                ['Physics', 'PHYS-AL', 'A-Level', '#059669'],
                ['Chemistry', 'CHEM-AL', 'A-Level', '#7c3aed'],
                ['Biology', 'BIO-AL', 'A-Level', '#dc2626'],
                ['Mathematics', 'MATH-OL', 'O-Level', '#1e40af'],
                ['Physics', 'PHYS-OL', 'O-Level', '#059669'],
                ['Chemistry', 'CHEM-OL', 'O-Level', '#7c3aed'],
            ];
            
            foreach ($sampleSubjects as $subject) {
                echo "INSERT INTO subjects (name, code, level, color_code) 
                             VALUES ('$subject[0]', '$subject[1]', '$subject[2]', '$subject[3]');";
                             ?>
<br>
                             <?php
            }
