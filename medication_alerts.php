<?php
require_once 'config.php';

// This file handles automated medication reminders
// Can be run as a cron job or called by other scripts

class MedicationAlert {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Check for medications due in the next hour
     */
    public function checkDueMedications() {
        $now = date('Y-m-d H:i:s');
        $inOneHour = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $sql = "
            SELECT 
                p.*,
                u.full_name as patient_name,
                u.phone_number,
                u.email,
                u.id as patient_id,
                doc.full_name as doctor_name,
                TIMEDIFF(?, p.next_dose_time) as time_until_dose
            FROM prescriptions p
            JOIN users u ON p.patient_id = u.id
            JOIN users doc ON p.doctor_id = doc.id
            WHERE 
                p.status = 'active'
                AND p.next_dose_time BETWEEN ? AND ?
                AND p.end_date >= CURDATE()
                AND p.start_date <= CURDATE()
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$now, $now, $inOneHour]);
        $dueMeds = $stmt->fetchAll();
        
        foreach ($dueMeds as $med) {
            $this->sendAlert($med);
        }
        
        return count($dueMeds);
    }
    
    /**
     * Check for missed medications
     */
    public function checkMissedMedications() {
        $oneHourAgo = date('Y-m-d H:i:s', strtotime('-1 hour'));
        $now = date('Y-m-d H:i:s');
        
        $sql = "
            SELECT 
                p.*,
                u.full_name as patient_name,
                u.phone_number,
                u.email,
                u.id as patient_id,
                doc.full_name as doctor_name
            FROM prescriptions p
            JOIN users u ON p.patient_id = u.id
            JOIN users doc ON p.doctor_id = doc.id
            LEFT JOIN medication_log ml ON p.id = ml.prescription_id 
                AND DATE(ml.taken_at) = CURDATE()
            WHERE 
                p.status = 'active'
                AND p.next_dose_time < ?
                AND p.next_dose_time > DATE_SUB(?, INTERVAL 2 HOUR)
                AND p.end_date >= CURDATE()
                AND ml.id IS NULL
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$now, $now]);
        $missedMeds = $stmt->fetchAll();
        
        foreach ($missedMeds as $med) {
            $this->sendMissedAlert($med);
            
            // Log the missed medication
            $this->logMissedMedication($med['id'], $med['patient_id']);
        }
        
        return count($missedMeds);
    }
    
    /**
     * Send alert via SMS and Email
     */
    private function sendAlert($medication) {
        $patient_name = $medication['patient_name'];
        $med_name = $medication['medication_name'];
        $dosage = $medication['dosage'];
        $time = date('h:i A', strtotime($medication['next_dose_time']));
        $minutes = round((strtotime($medication['next_dose_time']) - time()) / 60);
        
        // Prepare message
        $message = "⏰ MEDICATION REMINDER\n\n";
        $message .= "Hello $patient_name,\n\n";
        $message .= "It's time to take your medication:\n";
        $message .= "💊 $med_name ($dosage)\n";
        $message .= "⏱️ Due in $minutes minutes\n\n";
        $message .= "Instructions: {$medication['instructions']}\n\n";
        $message .= "Please take your medication on time.";
        
        // Send SMS (using Africa's Talking or similar service)
        $this->sendSMS($medication['phone_number'], $message);
        
        // Send Email
        $this->sendEmail($medication['email'], "Medication Reminder - Dawa Alert", $message);
        
        // Log the alert
        $this->logAlert($medication['id'], $medication['patient_id'], 'reminder');
    }
    
    /**
     * Send missed medication alert
     */
    private function sendMissedAlert($medication) {
        $patient_name = $medication['patient_name'];
        $med_name = $medication['medication_name'];
        $dosage = $medication['dosage'];
        $scheduled_time = date('h:i A', strtotime($medication['next_dose_time']));
        
        $message = "⚠️ MISSED MEDICATION ALERT\n\n";
        $message .= "Hello $patient_name,\n\n";
        $message .= "You missed your medication scheduled for $scheduled_time:\n";
        $message .= "💊 $med_name ($dosage)\n\n";
        $message .= "Please take it as soon as possible.\n";
        $message .= "If you've already taken it, please log it in the system.";
        
        // Send alerts
        $this->sendSMS($medication['phone_number'], $message);
        $this->sendEmail($medication['email'], "Missed Medication - Dawa Alert", $message);
        
        // Also alert caregiver if exists
        $this->alertCaregiver($medication['patient_id'], $medication);
        
        $this->logAlert($medication['id'], $medication['patient_id'], 'missed');
    }
    
    /**
     * Alert caregiver about missed medication
     */
    private function alertCaregiver($patient_id, $medication) {
        $sql = "
            SELECT u.* 
            FROM caregiver_patients cp
            JOIN users u ON cp.caregiver_id = u.id
            WHERE cp.patient_id = ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$patient_id]);
        $caregivers = $stmt->fetchAll();
        
        $message = "⚠️ PATIENT MISSED MEDICATION\n\n";
        $message .= "Your patient {$medication['patient_name']} missed their medication:\n";
        $message .= "💊 {$medication['medication_name']} ({$medication['dosage']})\n";
        $message .= "⏱️ Scheduled for: " . date('h:i A', strtotime($medication['next_dose_time'])) . "\n\n";
        $message .= "Please follow up with the patient.";
        
        foreach ($caregivers as $caregiver) {
            $this->sendSMS($caregiver['phone_number'], $message);
            $this->sendEmail($caregiver['email'], "Patient Missed Medication - Dawa Alert", $message);
        }
    }
    
    /**
     * Send SMS (placeholder - integrate with actual SMS service)
     */
    private function sendSMS($phone, $message) {
        // Integrate with Africa's Talking, Twilio, etc.
        // For now, log to database
        $sql = "INSERT INTO sms_log (phone_number, message, created_at) VALUES (?, ?, NOW())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$phone, $message]);
        
        // In production, you would call the SMS API here
        error_log("SMS to $phone: $message");
    }
    
    /**
     * Send Email
     */
    private function sendEmail($email, $subject, $message) {
        $headers = "From: noreply@dawaalert.com\r\n";
        $headers .= "Reply-To: support@dawaalert.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        // In production, use a proper mail library
        mail($email, $subject, $message, $headers);
        error_log("Email to $email: $subject");
    }
    
    /**
     * Log alert to database
     */
    private function logAlert($prescription_id, $patient_id, $type) {
        $sql = "INSERT INTO alert_log (prescription_id, patient_id, alert_type, sent_at) 
                VALUES (?, ?, ?, NOW())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$prescription_id, $patient_id, $type]);
    }
    
    /**
     * Log missed medication
     */
    private function logMissedMedication($prescription_id, $patient_id) {
        $sql = "INSERT INTO medication_log (prescription_id, patient_id, status, taken_at) 
                VALUES (?, ?, 'missed', NOW())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$prescription_id, $patient_id]);
    }
    
    /**
     * Update next dose times for active prescriptions
     */
    public function updateNextDoseTimes() {
        $sql = "
            UPDATE prescriptions 
            SET next_dose_time = DATE_ADD(
                last_taken_time,
                INTERVAL 
                    CASE 
                        WHEN frequency = 'Once daily' THEN 24
                        WHEN frequency = 'Twice daily' THEN 12
                        WHEN frequency = 'Three times daily' THEN 8
                        WHEN frequency = 'Four times daily' THEN 6
                        WHEN frequency LIKE '%hour%' THEN CAST(SUBSTRING_INDEX(frequency, ' ', 1) AS UNSIGNED)
                        ELSE 24
                    END HOUR
            )
            WHERE status = 'active' 
                AND end_date >= CURDATE()
                AND next_dose_time <= NOW()
        ";
        return $this->pdo->exec($sql);
    }
}

// If run from command line or cron
if (php_sapi_name() === 'cli') {
    $alerter = new MedicationAlert($pdo);
    
    echo "[" . date('Y-m-d H:i:s') . "] Checking for due medications...\n";
    $dueCount = $alerter->checkDueMedications();
    echo "Sent $dueCount reminders\n";
    
    echo "Checking for missed medications...\n";
    $missedCount = $alerter->checkMissedMedications();
    echo "Found $missedCount missed medications\n";
    
    echo "Updating next dose times...\n";
    $updated = $alerter->updateNextDoseTimes();
    echo "Updated $updated prescriptions\n";
}

// If called via web
if (isset($_GET['run'])) {
    $alerter = new MedicationAlert($pdo);
    $dueCount = $alerter->checkDueMedications();
    $missedCount = $alerter->checkMissedMedications();
    
    echo json_encode([
        'success' => true,
        'reminders_sent' => $dueCount,
        'missed_alerts' => $missedCount,
        'time' => date('Y-m-d H:i:s')
    ]);
}
?>