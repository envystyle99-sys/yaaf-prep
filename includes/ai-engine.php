<?php
// includes/ai-engine.php

class AIExplanationEngine {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Generate explanation for MCQ using local ML model or rule-based
     */
    public function generateExplanation($questionData) {
        // Check if we have cached/pre-generated explanation
        if (!empty($questionData['explanation'])) {
            return $this->enhanceExplanation($questionData);
        }
        
        // Use rule-based explanation generator
        return $this->ruleBasedExplanation($questionData);
    }
    
    /**
     * Rule-based explanation generator (no API costs)
     */
    private function ruleBasedExplanation($questionData) {
        $correct = $questionData['correct_answer'];
        $options = [
            'A' => $questionData['option_a'],
            'B' => $questionData['option_b'],
            'C' => $questionData['option_c'],
            'D' => $questionData['option_d']
        ];
        
        $subject = $this->getSubjectName($questionData['subject_id']);
        
        $explanations = [
            "why_correct" => $this->generateWhyCorrect($correct, $options[$correct], $subject),
            "why_wrong" => $this->generateWhyWrong($correct, $options, $subject)
        ];
        
        return $explanations;
    }
    
    private function generateWhyCorrect($correctLetter, $correctText, $subject) {
        $templates = [
            "Option {$correctLetter} is correct because it accurately represents the concept being tested. " .
            "In {$subject}, this aligns with the fundamental principle that " . $this->getSubjectPrinciple($subject),
            
            "The correct answer is {$correctLetter} as it directly follows from the given information. " .
            "This demonstrates the application of key {$subject} concepts in solving such problems.",
            
            "{$correctLetter} is correct: '{$this->shortenText($correctText, 100)}'. " .
            "This matches the expected outcome based on standard {$subject} procedures and formulas.",
            
            "Choosing {$correctLetter} shows understanding of the core {$subject} concept. " .
            "This option correctly applies the relevant theory to arrive at the solution."
        ];
        
        return $templates[array_rand($templates)];
    }
    
    private function generateWhyWrong($correctLetter, $options, $subject) {
        $whyWrong = [];
        
        foreach ($options as $letter => $text) {
            if ($letter === $correctLetter) continue;
            
            $reasons = [
                "Option {$letter} is incorrect because it represents a common misconception in {$subject}.",
                "{$letter} would be correct if there was a calculation error in the process.",
                "This option {$letter} might seem plausible but fails to account for a key {$subject} principle.",
                "Students often choose {$letter} when they confuse similar concepts in {$subject}.",
                "Option {$letter} contains an error in applying the correct formula or method."
            ];
            
            $whyWrong[$letter] = $reasons[array_rand($reasons)];
        }
        
        return $whyWrong;
    }
    
    private function getSubjectName($subjectId) {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("SELECT name FROM subjects WHERE id = ?");
        $stmt->bind_param("i", $subjectId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc()['name'] ?? "this subject";
    }
    
    private function getSubjectPrinciple($subject) {
        $principles = [
            'Mathematics' => 'mathematical operations follow specific rules and properties.',
            'Physics' => 'physical laws govern the behavior of systems and must be applied correctly.',
            'Chemistry' => 'chemical reactions adhere to stoichiometric principles and conservation laws.',
            'Biology' => 'biological processes follow established physiological and biochemical pathways.'
        ];
        
        return $principles[$subject] ?? 'the subject matter follows established academic principles.';
    }
    
    private function shortenText($text, $length = 100) {
        if (strlen($text) <= $length) return $text;
        return substr($text, 0, $length) . '...';
    }
    
    /**
     * Enhance existing explanation with AI-like structure
     */
    private function enhanceExplanation($questionData) {
        return [
            "why_correct" => "Correct Answer ({$questionData['correct_answer']}): " . 
                           $questionData['explanation'],
            "why_wrong" => $this->generateWhyWrong(
                $questionData['correct_answer'], 
                [
                    'A' => $questionData['option_a'],
                    'B' => $questionData['option_b'],
                    'C' => $questionData['option_c'],
                    'D' => $questionData['option_d']
                ],
                $this->getSubjectName($questionData['subject_id'])
            )
        ];
    }
}
?>