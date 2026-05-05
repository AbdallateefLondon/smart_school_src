<?php
$sections_json = array();
foreach ((array) $class_map as $class_row) {
    $sections_json[$class_row['id']] = isset($class_row['sections']) ? $class_row['sections'] : array();
}
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-search"></i> Select Criteria</h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/games/view/' . (int) $game['id']); ?>" class="btn btn-default btn-sm">Back to Game</a>
                        </div>
                    </div>
                    <div class="box-body">
                        <?php if (!empty($error_message)) { ?>
                            <div class="alert alert-danger"><?php echo html_escape($error_message); ?></div>
                        <?php } ?>
                        <form role="form" action="<?php echo site_url('admin/games/assign/' . (int) $game['id']); ?>" method="post" class="row">
                            <?php echo $this->customlib->getCSRF(); ?>
                            <input type="hidden" name="game_id" value="<?php echo (int) $game['id']; ?>">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Class</label><small class="req"> *</small>
                                    <select autofocus id="class_id" name="class_id" class="form-control">
                                        <option value="">Select</option>
                                        <?php foreach ((array) $class_map as $class_row) { ?>
                                            <option value="<?php echo (int) $class_row['id']; ?>" <?php echo (string) $class_id === (string) $class_row['id'] ? 'selected' : ''; ?>>
                                                <?php echo html_escape($class_row['class']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Section</label><small class="req"> *</small>
                                    <select id="section_id" name="section_id" class="form-control">
                                        <option value="">Select</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-md-12">
                                    <button type="submit" name="search" value="search_filter" class="btn btn-primary pull-right btn-sm checkbox-toggle">
                                        <i class="fa fa-search"></i> Search
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <?php if (isset($resultlist)) { ?>
                    <form method="post" action="<?php echo site_url('admin/games/save_assignments'); ?>" id="assign_form">
                        <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-users"></i> Assign Game to Students</h3>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <h4><?php echo html_escape($game['title']); ?></h4>
                                    <p class="text-muted">Only the selected students will see this game in their portal.</p>
                                    <input type="hidden" name="game_id" value="<?php echo (int) $game['id']; ?>">
                                    <input type="hidden" name="post_class_id" value="<?php echo (int) $class_id; ?>">
                                    <input type="hidden" name="post_section_id" value="<?php echo (int) $section_id; ?>">
                                </div>
                                <div class="col-md-8">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <tbody>
                                                <tr>
                                                    <th><input style="vertical-align: text-top;" type="checkbox" id="select_all"/> All</th>
                                                    <th>Admission No</th>
                                                    <th>Student Name</th>
                                                    <th>Class</th>
                                                    <th>Status</th>
                                                </tr>
                                                <?php if (empty($resultlist)) { ?>
                                                    <tr>
                                                        <td colspan="5" class="text-danger text-center">No record found</td>
                                                    </tr>
                                                <?php } else { ?>
                                                    <?php foreach ($resultlist as $student) { ?>
                                                        <tr>
                                                            <td>
                                                                <input class="checkbox" type="checkbox" name="students_id[]" value="<?php echo (int) $student['student_session_id']; ?>" <?php echo !empty($student['is_assigned']) ? 'checked' : ''; ?>/>
                                                            </td>
                                                            <td><?php echo html_escape($student['admission_no']); ?></td>
                                                            <td><?php echo html_escape($student['student_name']); ?></td>
                                                            <td><?php echo html_escape($student['class'] . ' (' . $student['section'] . ')'); ?></td>
                                                            <td>
                                                                <span class="label <?php echo !empty($student['is_assigned']) ? 'label-success' : 'label-default'; ?>">
                                                                    <?php echo !empty($student['is_assigned']) ? 'Assigned' : 'Not Assigned'; ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php } ?>
                                                <?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm pull-right" id="saveAssignmentBtn" data-loading-text="<i class='fa fa-spinner fa-spin'></i> Please wait">Save</button>
                                    <br><br>
                                </div>
                            </div>
                        </div>
                    </form>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>
</div>
<script>
(function ($) {
    'use strict';
    var sectionsByClass = <?php echo json_encode($sections_json); ?>;
    var selectedSectionId = '<?php echo html_escape((string) $section_id); ?>';

    function populateSections(classId, selected) {
        var $section = $('#section_id');
        $section.html('<option value="">Select</option>');
        $.each(sectionsByClass[classId] || [], function (_, section) {
            var option = $('<option>', {
                value: section.id,
                text: section.section
            });
            if (String(selected) === String(section.id)) {
                option.prop('selected', true);
            }
            $section.append(option);
        });
    }

    $(document).on('change', '#class_id', function () {
        populateSections($(this).val(), 0);
    });

    $("#select_all").change(function () {
        $(".checkbox").prop('checked', $(this).prop("checked"));
    });

    $('.checkbox').change(function () {
        if (!$(this).prop("checked")) {
            $("#select_all").prop('checked', false);
        }

        if ($('.checkbox:checked').length === $('.checkbox').length) {
            $("#select_all").prop('checked', true);
        }
    });

    $("#assign_form").submit(function (e) {
        e.preventDefault();
        if (!confirm("Are you sure?")) {
            return;
        }

        var $button = $('#saveAssignmentBtn');
        $.ajax({
            type: "POST",
            dataType: 'json',
            url: $("#assign_form").attr('action'),
            data: $("#assign_form").serialize(),
            beforeSend: function () {
                $button.button('loading');
            },
            success: function (data) {
                if (data.status) {
                    successMsg(data.message || 'Student assignment updated successfully.');
                } else {
                    errorMsg(data.message || 'Could not save student assignments.');
                }
            },
            error: function () {
                errorMsg('Could not save student assignments.');
            },
            complete: function () {
                $button.button('reset');
            }
        });
    });

    $(document).ready(function () {
        populateSections($('#class_id').val(), selectedSectionId);
        if ($('.checkbox:checked').length && $('.checkbox:checked').length === $('.checkbox').length) {
            $("#select_all").prop('checked', true);
        }
    });
})(jQuery);
</script>
