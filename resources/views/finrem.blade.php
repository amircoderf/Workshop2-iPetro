<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>Edit Report</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/finrem.css') }}">

    <link rel="stylesheet" href="https://uicdn.toast.com/tui-image-editor/latest/tui-image-editor.css">
  </head>

  <body>

    <div class="container py-5">
        
        <div class="row justify-content-center">
            <div class="col-lg-9">
                
                <div class="mb-5 text-center">
                    <h3 class="mb-2">Generate Report</h3>
                    <p class="text-muted">Select an inspection ID to view findings and attach photos.</p>
                </div>

                <div class="card p-4 mb-5 shadow-sm border-0">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-muted small text-uppercase mb-2">Inspection Report ID</label>
                        
                        <select class="selectpicker w-100" 
                                data-style="btn-white" 
                                data-live-search="true" 
                                title="Search or select a report..." 
                                id="inspection_select">
                                 
                          @foreach ($reports as $report)
                            <option value="{{ $report->inspection_id }}" data-subtext="Ref: {{ $report->report_no }}">
                                {{ $report->report_no }} (ID: {{ $report->inspection_id }})
                            </option>
                          @endforeach
                        </select>
                    </div>
                </div>

                <div id="results_container">
                    <div class="text-center py-5 empty-state">
                        <div class="text-muted" style="opacity: 0.5; font-size: 3rem; margin-bottom: 1rem;">📄</div>
                        <p class="text-muted">Please select a report above to begin.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <button id="floatingGenerateBtn" class="floating-generate-btn" style="display: none;">
        <i class="fas fa-file-pdf"></i>
        <span class="btn-text">Generate Report</span>
    </button>

    <div class="modal fade" id="sharedPhotoModal" tabindex="-1" aria-hidden="true" data-backdrop="static">
      <div class="modal-dialog modal-lg modal-dialog-centered"> 
        <div class="modal-content">
          <div class="modal-header">
            <div>
                <h5 class="modal-title font-weight-bold">Attach Photo Details</h5>
                <span id="queueProgress" class="badge badge-primary mt-1" style="display:none; font-size: 0.8rem;">Photo 1 of 3</span>
            </div>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="modalCloseBtn">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body p-4">
            
            <div class="row">
                <div class="col-md-5 mb-4 mb-md-0">
                    <div class="text-center h-100 d-flex flex-column">
                        <div class="p-2 bg-light rounded border mb-2 flex-grow-1 d-flex align-items-center justify-content-center">
                            <img id="modalPhotoImage" src="" class="img-fluid rounded shadow-sm" style="max-height: 220px; object-fit: contain;">
                        </div>
                        
                        <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="editInModalBtn">
                            <i class="fas fa-pencil-alt mr-1"></i> Edit Image
                        </button>

                        <h6 class="font-weight-bold text-dark mb-1">Photo Caption</h6>
                        <p id="modalPhotoCaption" class="text-muted small text-wrap px-2">No caption available</p>
                    </div>
                </div>

                <div class="col-md-7">
                    <input type="hidden" id="modalPhotoId" name="selected_photo_id">
                    
                    <div class="form-group">
                        <label class="font-weight-bold small text-uppercase text-muted">Select Finding <span class="text-danger">*</span></label>
                        
                        <select class="selectpicker w-100" 
                                data-live-search="true" 
                                title="Choose finding..." 
                                id="finding_select" 
                                data-size="5">
                                 
                          @foreach ($findings as $finding)
                            <option value="{{ $finding->finding_id }}" data-content="<div class='text-wrap' style='font-size:0.9rem'>{{ $finding->description }}</div>">
                                {{ $finding->description }}
                            </option>
                          @endforeach
                        </select>
                        <small class="text-danger d-none" id="error_finding">Please select a finding.</small>
                    </div>

                    <div class="form-group mt-4">
                        <label class="font-weight-bold small text-uppercase text-muted">Select Recommendation <span class="text-danger">*</span></label>
                        
                        <select class="selectpicker w-100" 
                                data-live-search="true" 
                                title="Choose recommendation..." 
                                id="recommendation_select" 
                                data-size="5">
                                 
                          @foreach ($recommendations as $recomendation)
                            <option value="{{ $recomendation->recommendation_id }}" data-content="<div class='text-wrap' style='font-size:0.9rem'>{{ $recomendation->description }}</div>">
                                {{ $recomendation->description }}
                            </option>
                          @endforeach
                        </select>
                        <small class="text-danger d-none" id="error_recommendation">Please select a recommendation.</small>
                    </div>
                </div>
            </div>

          </div>
          <div class="modal-footer justify-content-between align-items-center">
            
            <button type="button" 
                    class="btn btn-outline-danger btn-circle" 
                    id="deletePhotoBtn" 
                    data-toggle="tooltip" 
                    data-placement="top" 
                    title="Delete Photo">
                <i class="fas fa-trash-alt"></i>
            </button>
            
            <div>
                <button type="button" class="btn btn-secondary px-4 mr-2" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary px-4" id="confirmAddBtn">Confirm Attachment</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="editorModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Edit Photo</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="editorCloseBtn">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body p-0">
            <div id="tui-image-editor-container"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" id="cancelEditBtn" data-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveEditedImageBtn"><i class="fas fa-save me-1"></i> Save Edited Photo</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/4.5.0/fabric.min.js"></script>
    <script src="https://uicdn.toast.com/tui.code-snippet/v1.5.0/tui-code-snippet.min.js"></script>
    <script src="https://uicdn.toast.com/tui-color-picker/v2.2.6/tui-color-picker.min.js"></script>
    <script src="https://uicdn.toast.com/tui-image-editor/latest/tui-image-editor.js"></script>

    <script>
      $(document).ready(function() {
        
        $('[data-toggle="tooltip"]').tooltip();
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

        // --- GLOBAL STATE FOR QUEUE ---
        let photoQueue = [];
        let currentQueueIndex = 0;
        let isProcessingQueue = false;

        // Editor Vars
        let imageEditor = null;
        let currentEditingPhotoId = null;
        let currentEditingUrl = null;

        // --- Helper: Generate Photo Card with Checkbox ---
        function generatePhotoCard(photo) {
            return `
                <div class="col-6 col-md-3 mb-3 photo-item" id="photo-card-container-${photo.photo_id}">
                    <div class="card photo-card h-100" onclick="toggleCardSelection(this, '${photo.photo_id}')">
                        <div class="photo-checkbox-wrapper">
                             <input type="checkbox" class="photo-chk" value="${photo.photo_id}" onclick="event.stopPropagation(); toggleCardSelection($(this).closest('.photo-card')[0], '${photo.photo_id}')">
                        </div>

                        <div style="height: 120px; overflow: hidden; position: relative;">
                            <img src="/storage/${photo.file_path}?t=${new Date().getTime()}" class="w-100 h-100 photo-img" style="object-fit: cover;" id="img-thumb-${photo.photo_id}">
                        </div>
                        <div class="card-body p-2 d-flex flex-column">
                            <p class="card-text small text-muted mb-2 text-truncate" title="${photo.caption}">
                                ${photo.caption || 'No Caption'}
                            </p>
                            <div class="d-none photo-data" 
                                 data-id="${photo.photo_id}" 
                                 data-src="/storage/${photo.file_path}" 
                                 data-caption="${photo.caption || ''}"></div>
                        </div>
                    </div>
                </div>
            `;
        }

        // --- Global function for onclick event ---
        window.toggleCardSelection = function(card, id) {
            let $checkbox = $(card).find('.photo-chk');
            let isChecked = $checkbox.prop('checked');
            
            // Toggle
            $checkbox.prop('checked', !isChecked);
            
            if(!isChecked) {
                $(card).addClass('selected-card');
            } else {
                $(card).removeClass('selected-card');
                $('#selectAllPhotos').prop('checked', false);
            }
            updateQueueButton();
        };

        // --- Handle "Select All" ---
        $(document).on('change', '#selectAllPhotos', function() {
            let isChecked = $(this).is(':checked');
            $('.photo-chk').each(function() {
                $(this).prop('checked', isChecked);
                if(isChecked) $(this).closest('.photo-card').addClass('selected-card');
                else $(this).closest('.photo-card').removeClass('selected-card');
            });
            updateQueueButton();
        });

        // --- Update Button Visibility ---
        function updateQueueButton() {
            let count = $('.photo-chk:checked').length;
            if(count > 0) {
                $('#processQueueBtn').fadeIn().find('span').text(`Process ${count} Selected Photo${count > 1 ? 's' : ''}`);
            } else {
                $('#processQueueBtn').fadeOut();
            }
        }

        // --- START QUEUE PROCESS ---
        $(document).on('click', '#processQueueBtn', function() {
            photoQueue = [];
            $('.photo-chk:checked').each(function() {
                // Get data from the hidden div inside the card
                let $data = $(this).closest('.photo-card').find('.photo-data');
                photoQueue.push({
                    id: $data.data('id'),
                    src: $data.data('src'),
                    caption: $data.data('caption')
                });
            });

            if(photoQueue.length === 0) return;

            // Initialize Wizard
            isProcessingQueue = true;
            currentQueueIndex = 0;
            loadWizardStep();
            $('#sharedPhotoModal').modal('show');
        });

        // --- Load Wizard Step (One Photo) ---
        function loadWizardStep() {
            let photo = photoQueue[currentQueueIndex];
            
            // Update UI
            $('#modalPhotoImage').attr('src', photo.src + "?t=" + new Date().getTime());
            $('#modalPhotoCaption').text(photo.caption || 'No Caption');
            $('#modalPhotoId').val(photo.id);
            
            // Clear inputs
            $('#finding_select').selectpicker('val', '');
            $('#recommendation_select').selectpicker('val', '');
            $('.text-danger').addClass('d-none');

            // Logic for Buttons
            let total = photoQueue.length;
            if (total > 1) {
                $('#queueProgress').show().text(`Photo ${currentQueueIndex + 1} of ${total}`);
                if (currentQueueIndex === total - 1) {
                    $('#confirmAddBtn').text('Save & Finish');
                } else {
                    $('#confirmAddBtn').text('Save & Next');
                }
            } else {
                $('#queueProgress').hide();
                $('#confirmAddBtn').text('Confirm Attachment');
            }
        }

        // --- OPEN EDITOR FROM WIZARD ---
        $('#editInModalBtn').click(function() {
            // Get current photo details from the modal
            let photoId = $('#modalPhotoId').val();
            let photoSrc = $('#modalPhotoImage').attr('src').split('?')[0]; // Remove timestamp
            
            currentEditingPhotoId = photoId;
            currentEditingUrl = photoSrc;
            
            // Hide Wizard, Show Editor
            $('#sharedPhotoModal').modal('hide');
            $('#editorModal').modal('show');
        });

        // --- SAVE WIZARD STEP ---
        $('#confirmAddBtn').click(function() {
            let findingId = $('#finding_select').val();
            let recommendationId = $('#recommendation_select').val();
            let photoId = $('#modalPhotoId').val();
            let inspectionId = $('#inspection_select').val();

            if (!findingId || !recommendationId) {
                if(!findingId) $('#error_finding').removeClass('d-none');
                if(!recommendationId) $('#error_recommendation').removeClass('d-none');
                return;
            }

            let $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

            $.ajax({
                url: '/store-photo-report',
                type: 'POST',
                data: {
                    inspection_id: inspectionId,
                    photo_id: photoId,
                    finding_id: findingId,
                    recommendation_id: recommendationId
                },
                success: function(response) {
                    // Logic for Next Step
                    currentQueueIndex++;
                    
                    if(isProcessingQueue && currentQueueIndex < photoQueue.length) {
                        // Load Next
                        loadWizardStep();
                    } else {
                        // Finish
                        $('#sharedPhotoModal').modal('hide');
                        alert('All selected photos processed successfully!');
                        $('#inspection_select').trigger('change'); // Refresh grid
                        photoQueue = [];
                        isProcessingQueue = false;
                        $('#processQueueBtn').hide();
                    }
                },
                error: function() { alert('Error saving data.'); },
                complete: function() { $btn.prop('disabled', false); }
            });
        });

        // --- DELETE PHOTO LOGIC ---
        $('#deletePhotoBtn').on('click', function() {
            if(!confirm("Delete this photo permanently?")) return;
            let photoId = $('#modalPhotoId').val();
            $.ajax({
                url: '/delete-photo', 
                type: 'POST', 
                data: { photo_id: photoId },
                success: function() {
                    // Remove from queue if in queue
                    if(isProcessingQueue) {
                        photoQueue.splice(currentQueueIndex, 1);
                        if(currentQueueIndex >= photoQueue.length) currentQueueIndex--; // Step back if last
                        
                        if(photoQueue.length === 0) {
                            $('#sharedPhotoModal').modal('hide');
                            $('#inspection_select').trigger('change');
                        } else {
                            loadWizardStep();
                        }
                    } else {
                        $('#sharedPhotoModal').modal('hide');
                        $('#inspection_select').trigger('change');
                    }
                }
            });
        });

        // --- EDITOR LOGIC (Toast UI) ---
        $('#editorModal').on('shown.bs.modal', function () {
            if (imageEditor) imageEditor.destroy();
            $('#tui-image-editor-container').empty(); 
            const blackTheme = { 'common.bi.image': 'none', 'header.display': 'none', 'loadButton.display': 'none' };
            imageEditor = new tui.ImageEditor('#tui-image-editor-container', {
                includeUI: { loadImage: { path: currentEditingUrl, name: 'Img' }, theme: blackTheme, initMenu: 'draw', menuBarPosition: 'left' },
                cssMaxWidth: 1000, cssMaxHeight: 700, selectionStyle: { cornerSize: 20, rotatingPointOffset: 70 }
            });
            window.onresize = function() { imageEditor.ui.resizeEditor(); }
        });

        $('#saveEditedImageBtn').on('click', function() {
            let $btn = $(this);
            $btn.prop('disabled', true).text('Saving...');
            let dataURL = imageEditor.toDataURL();

            $.ajax({
                url: '/update-photo-editor', method: 'POST', data: { photo_id: currentEditingPhotoId, image: dataURL },
                success: function(res) { 
                    $('#editorModal').modal('hide');
                    // If we came from the Queue Wizard, reopen it
                    if(isProcessingQueue) {
                        $('#sharedPhotoModal').modal('show');
                        // Update the src in the queue object
                        // We add a timestamp to force reload
                        let newSrc = currentEditingUrl; // Base URL stays same, file content changed
                        photoQueue[currentQueueIndex].src = newSrc; 
                        
                        // Force image refresh in modal
                        $('#modalPhotoImage').attr('src', newSrc + "?t=" + new Date().getTime());
                    } else {
                        $('#inspection_select').trigger('change');
                    }
                    alert('Photo updated!');
                },
                error: function() { alert('Error saving image.'); },
                complete: function() { $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Edited Photo'); }
            });
        });
        
        // Re-open wizard if cancelled editor (optional UX)
        $('#editorModal').on('hidden.bs.modal', function() {
             if(isProcessingQueue && !$('#sharedPhotoModal').hasClass('show')) {
                 $('#sharedPhotoModal').modal('show');
             }
        });

        // --- AJAX LOAD MAIN DATA ---
        $('#inspection_select').on('change', function () {
            let id = $(this).val();
            $('#floatingGenerateBtn, #processQueueBtn').hide();
            if(!id) { $('.empty-state').show(); $('#results_container').empty(); return; }

            $('.empty-state').hide();
            $('#results_container').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div><p>Loading...</p></div>');

            $.ajax({
                url: '/inspection/' + id, type: 'GET', dataType: 'json',
                success: function (data) {
                    $('#results_container').empty();
                    
                    // Header & Photos
                    let headerHtml = `
                        <div class="card shadow-sm mb-5 border-0">
                            <div class="card-header bg-white pt-4 px-4 d-flex justify-content-between align-items-center">
                                <div><h5 class="font-weight-bold mb-0">Available Photos</h5><p class="text-muted small mb-0">Select photos to process.</p></div>
                                <div class="d-flex align-items-center">
                                    <div class="custom-control custom-checkbox mr-3">
                                        <input type="checkbox" class="custom-control-input" id="selectAllPhotos">
                                        <label class="custom-control-label font-weight-bold small text-uppercase" for="selectAllPhotos">Select All</label>
                                    </div>
                                    <button class="btn btn-process-queue" id="processQueueBtn" style="display:none;">
                                        <i class="fas fa-layer-group mr-1"></i> <span>Process Selected</span>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <div class="row" id="available_photos_row"></div>
                            </div>
                        </div>`;
                    $('#results_container').append(headerHtml);

                    if (data.equipment_photos.length > 0) {
                        data.equipment_photos.forEach(p => $('#available_photos_row').append(generatePhotoCard(p)));
                    } else {
                        $('#available_photos_row').html('<div class="col-12 text-center text-muted p-4">No photos available.</div>');
                    }

                    // Findings Section
                    $('#results_container').append('<h6 class="font-weight-bold text-muted small text-uppercase mb-3 pl-1">Generated Findings</h6>');
                    if(data.report_data.length === 0) $('#results_container').append('<div class="text-center py-4 bg-white border rounded text-muted">No findings yet.</div>');
                    else {
                        data.report_data.forEach(item => {
                            let photoHtml = item.photo ? `<img src="/storage/${item.photo.file_path}" class="img-fluid shadow-sm" style="height:100%; object-fit:cover;">` : '<span class="text-muted small">No Photo</span>';
                            let editBtn = item.photo ? `<button class="edit-report-btn edit-report-btn-absolute" data-photo-id="${item.photo.photo_id}" data-photo-src="/storage/${item.photo.file_path}"><i class="fas fa-pencil-alt"></i></button>` : '';
                            
                            $('#results_container').append(`
                                <div class="card finding-card shadow-sm mb-4">
                                  <div class="card-body p-4" style="position: relative;">
                                    ${editBtn}
                                    <button class="delete-report-btn delete-report-btn-absolute" data-id="${item.report_id}"><i class="fas fa-trash-alt"></i></button>
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="mb-3"><div class="finding-title">Finding</div><div class="finding-content">${item.finding.description}</div></div>
                                            <div><div class="finding-title">Recommendation</div><div class="finding-content">${item.recommendation.description}</div></div>
                                        </div>
                                        <div class="col-md-4 text-center bg-light rounded d-flex align-items-center justify-content-center" style="height:150px; overflow:hidden;">
                                            ${photoHtml}
                                        </div>
                                    </div>
                                  </div>
                                </div>
                            `);
                        });
                        $('#floatingGenerateBtn').fadeIn().css('display', 'flex');
                    }
                }
            });
        });
        
        // --- Single Edit Button in Report List ---
        $(document).on('click', '.edit-report-btn', function() {
            currentEditingPhotoId = $(this).data('photo-id');
            currentEditingUrl = $(this).data('photo-src');
            isProcessingQueue = false; // Not in wizard mode
            $('#editorModal').modal('show');
        });

        // --- Delete Report Finding ---
        $(document).on('click', '.delete-report-btn', function() {
             if(confirm('Remove this finding?')) {
                 $.post('/delete-photo-report', { report_id: $(this).data('id') }, function() {
                     $('#inspection_select').trigger('change');
                 });
             }
        });

      });
    </script>
  </body>
</html>