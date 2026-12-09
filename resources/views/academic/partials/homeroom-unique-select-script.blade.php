<script>
    (function () {
        function syncHomeroomSelectGroup(groupName) {
            var selects = Array.prototype.slice.call(
                document.querySelectorAll('select[data-homeroom-select][data-homeroom-group="' + groupName + '"]')
            );
            if (selects.length === 0) {
                return;
            }

            var ownersByTeacher = {};
            selects.forEach(function (select) {
                var val = select.value;
                if (val !== '') {
                    ownersByTeacher[val] = {
                        classroomId: select.dataset.classroomId || '',
                        classroomName: select.dataset.classroomName || 'kelas lain',
                    };
                }
            });

            selects.forEach(function (select) {
                var currentClassroomId = select.dataset.classroomId || '';
                Array.prototype.slice.call(select.options).forEach(function (option) {
                    if (!option.value) {
                        return;
                    }

                    var baseName = option.dataset.teacherName || option.textContent.trim();
                    var owner = ownersByTeacher[option.value];
                    var assignedElsewhere = owner && owner.classroomId !== currentClassroomId;

                    option.disabled = Boolean(assignedElsewhere);
                    option.textContent = assignedElsewhere
                        ? baseName + ' (Wali ' + owner.classroomName + ')'
                        : baseName;
                });
            });
        }

        function bindHomeroomSelects() {
            var groups = {};
            document.querySelectorAll('select[data-homeroom-select]').forEach(function (select) {
                var group = select.dataset.homeroomGroup || 'default';
                groups[group] = true;

                if (select.dataset.homeroomSyncBound === '1') {
                    return;
                }
                select.dataset.homeroomSyncBound = '1';
                select.addEventListener('change', function () {
                    syncHomeroomSelectGroup(group);
                });
            });

            Object.keys(groups).forEach(syncHomeroomSelectGroup);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindHomeroomSelects);
        } else {
            bindHomeroomSelects();
        }
        document.addEventListener('livewire:navigated', bindHomeroomSelects);
    })();
</script>
