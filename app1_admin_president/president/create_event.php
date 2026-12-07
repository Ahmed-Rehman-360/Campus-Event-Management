<?php
/**
 * Create Event - President Only
 * Create new events for the society
 */

define('ACCESS_ALLOWED', true);
// require_once '../config_app.php';
require_once __DIR__ . '/../config_app.php';


// Security check
requireLogin();
checkUserType(['president']);

$president_id = getUserId();
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $result = createEvent($president_id, $_POST, $_FILES);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        redirectTo('events.php');
    } else {
        $errors = $result['errors'];
    }
}

// Page configuration
$page_title = 'Create New Event';
$show_sidebar = true;

// include '../includes/header.php';
include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="page-title">
                <i class="fas fa-plus-circle me-2"></i>Create New Event
            </h1>
            <p class="text-muted">Fill in the details to create a new event</p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="/campus_event_management/app1_admin_president/president/events.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Events
            </a>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <strong><i class="fas fa-exclamation-circle me-2"></i>Please fix the following errors:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-4">
        <form method="POST" enctype="multipart/form-data" id="createEventForm" class="needs-validation" novalidate>
            
            <!-- Basic Information -->
            <div class="form-section mb-5">
                <h5 class="form-section-title">
                    <i class="fas fa-info-circle me-2"></i>Basic Information
                </h5>
                
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="title" class="form-label required">Event Title</label>
                        <input type="text" 
                               class="form-control" 
                               id="title" 
                               name="title" 
                               value="<?= $_POST['title'] ?? '' ?>"
                               placeholder="e.g., Annual Tech Conference 2025"
                               required>
                        <div class="invalid-feedback">Please provide an event title.</div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="event_type" class="form-label required">Event Type</label>
                        <select class="form-select" id="event_type" name="event_type" required>
                            <option value="">Select Type</option>
                            <option value="Seminar" <?= (($_POST['event_type'] ?? '') === 'Seminar') ? 'selected' : '' ?>>Seminar</option>
                            <option value="Workshop" <?= (($_POST['event_type'] ?? '') === 'Workshop') ? 'selected' : '' ?>>Workshop</option>
                            <option value="Game" <?= (($_POST['event_type'] ?? '') === 'Game') ? 'selected' : '' ?>>Game</option>
                        </select>
                        <div class="invalid-feedback">Please select an event type.</div>
                    </div>
                </div>
                
                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <label for="host_name" class="form-label required">Host Name</label>
                        <input type="text" 
                               class="form-control" 
                               id="host_name" 
                               name="host_name" 
                               value="<?= $_POST['host_name'] ?? '' ?>"
                               placeholder="e.g., Dr. Ahmed Khan"
                               required>
                        <div class="invalid-feedback">Please provide host name.</div>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="venue" class="form-label required">Venue</label>
                        <input type="text" 
                               class="form-control" 
                               id="venue" 
                               name="venue" 
                               value="<?= $_POST['venue'] ?? '' ?>"
                               placeholder="e.g., Main Auditorium"
                               required>
                        <div class="invalid-feedback">Please provide venue.</div>
                    </div>
                </div>
                
                <div class="mt-3">
                    <label for="description" class="form-label required">Event Description</label>
                    <textarea class="form-control" 
                              id="description" 
                              name="description" 
                              rows="4" 
                              placeholder="Provide a detailed description of the event..."
                              required><?= $_POST['description'] ?? '' ?></textarea>
                    <div class="invalid-feedback">Please provide event description.</div>
                </div>
            </div>
            
            <!-- Date & Time -->
            <div class="form-section mb-5">
                <h5 class="form-section-title">
                    <i class="fas fa-calendar-alt me-2"></i>Date & Time
                </h5>
                
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="event_date" class="form-label required">Event Date</label>
                        <input type="date" 
                               class="form-control" 
                               id="event_date" 
                               name="event_date" 
                               value="<?= $_POST['event_date'] ?? '' ?>"
                               min="<?= date('Y-m-d') ?>"
                               required>
                        <div class="invalid-feedback">Please select event date.</div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="event_time" class="form-label required">Start Time</label>
                        <input type="time" 
                               class="form-control" 
                               id="event_time" 
                               name="event_time" 
                               value="<?= $_POST['event_time'] ?? '' ?>"
                               required>
                        <div class="invalid-feedback">Please select start time.</div>
                    </div>
                    
                    <div class="col-md-4">
                        <label for="duration_minutes" class="form-label required">Duration (minutes)</label>
                        <input type="number" 
                               class="form-control" 
                               id="duration_minutes" 
                               name="duration_minutes" 
                               value="<?= $_POST['duration_minutes'] ?? '60' ?>"
                               min="30"
                               step="15"
                               placeholder="e.g., 90"
                               required>
                        <div class="invalid-feedback">Duration must be at least 30 minutes.</div>
                    </div>
                </div>
            </div>
            
            <!-- Game Specific Fields (Hidden by default) -->
            <div class="form-section mb-5" id="gameFields" style="display: none;">
                <h5 class="form-section-title">
                    <i class="fas fa-trophy me-2"></i>Game Configuration
                </h5>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Configure team settings for your game event
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="number_of_teams" class="form-label">Number of Teams</label>
                        <input type="number" 
                               class="form-control" 
                               id="number_of_teams" 
                               name="number_of_teams" 
                               value="<?= $_POST['number_of_teams'] ?? '2' ?>"
                               min="2"
                               max="10">
                        <small class="text-muted">Minimum 2 teams required</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="team_size" class="form-label">Team Size (Max Players)</label>
                        <input type="number" 
                               class="form-control" 
                               id="team_size" 
                               name="team_size" 
                               value="<?= $_POST['team_size'] ?? '5' ?>"
                               min="1"
                               max="50">
                        <small class="text-muted">Maximum players per team</small>
                    </div>
                </div>
            </div>
            
            <!-- Event Poster -->
            <div class="form-section mb-5">
                <h5 class="form-section-title">
                    <i class="fas fa-image me-2"></i>Event Poster
                </h5>
                
                <div class="upload-area" id="posterUploadArea">
                    <input type="file" 
                           class="form-control" 
                           id="poster" 
                           name="poster" 
                           accept="image/*"
                           required
                           style="display: none;">
                    <div class="upload-placeholder" id="uploadPlaceholder">
                        <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                        <h5>Upload Event Poster</h5>
                        <p class="text-muted">Click to browse or drag and drop</p>
                        <small class="text-muted">Supported formats: JPEG, PNG, GIF (Max 5MB)</small>
                    </div>
                    <div class="upload-preview" id="uploadPreview" style="display: none;">
                        <img id="previewImage" src="" alt="Preview" class="img-fluid rounded">
                        <button type="button" class="btn btn-sm btn-danger mt-2" id="removeImage">
                            <i class="fas fa-times me-1"></i>Remove
                        </button>
                    </div>
                </div>
                <div class="invalid-feedback d-block" id="posterError"></div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <div class="row">
                    <div class="col-md-6">
                        <button type="button" class="btn btn-outline-secondary" onclick="history.back()">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <button type="submit" name="create_event" class="btn btn-primary btn-lg px-5">
                            <i class="fas fa-check-circle me-2"></i>Create Event
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.form-section-title {
    color: var(--primary-color);
    font-weight: 700;
    margin-bottom: 1.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--border-color);
}

.required::after {
    content: " *";
    color: var(--danger-color);
}

.upload-area {
    border: 3px dashed var(--border-color);
    border-radius: var(--border-radius);
    padding: 3rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.upload-area:hover {
    border-color: var(--primary-color);
    background: rgba(37, 99, 235, 0.05);
}

.upload-area.dragover {
    border-color: var(--primary-color);
    background: rgba(37, 99, 235, 0.1);
}

.upload-preview img {
    max-height: 400px;
    object-fit: contain;
}

.form-actions {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 2px solid var(--border-color);
}
</style>

<script>
// Show/hide game fields based on event type
document.getElementById('event_type').addEventListener('change', function() {
    const gameFields = document.getElementById('gameFields');
    const numberTeams = document.getElementById('number_of_teams');
    const teamSize = document.getElementById('team_size');
    
    if (this.value === 'Game') {
        gameFields.style.display = 'block';
        numberTeams.required = true;
        teamSize.required = true;
    } else {
        gameFields.style.display = 'none';
        numberTeams.required = false;
        teamSize.required = false;
    }
});

// Trigger on page load if Game is already selected
if (document.getElementById('event_type').value === 'Game') {
    document.getElementById('event_type').dispatchEvent(new Event('change'));
}

// File upload handling
const posterInput = document.getElementById('poster');
const uploadArea = document.getElementById('posterUploadArea');
const uploadPlaceholder = document.getElementById('uploadPlaceholder');
const uploadPreview = document.getElementById('uploadPreview');
const previewImage = document.getElementById('previewImage');
const removeImageBtn = document.getElementById('removeImage');

uploadArea.addEventListener('click', () => posterInput.click());

posterInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        if (file.size > 5 * 1024 * 1024) {
            document.getElementById('posterError').textContent = 'File size exceeds 5MB limit';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            uploadPlaceholder.style.display = 'none';
            uploadPreview.style.display = 'block';
            document.getElementById('posterError').textContent = '';
        };
        reader.readAsDataURL(file);
    }
});

removeImageBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    posterInput.value = '';
    uploadPlaceholder.style.display = 'block';
    uploadPreview.style.display = 'none';
    previewImage.src = '';
});

// Drag and drop
uploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', function() {
    this.classList.remove('dragover');
});

uploadArea.addEventListener('drop', function(e) {
    e.preventDefault();
    this.classList.remove('dragover');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        posterInput.files = files;
        posterInput.dispatchEvent(new Event('change'));
    }
});

// Form validation
(function() {
    'use strict';
    const form = document.getElementById('createEventForm');
    
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    }, false);
})();
</script>

<?php 
// include '../includes/footer.php';
include __DIR__ . '/../includes/footer.php';
?>