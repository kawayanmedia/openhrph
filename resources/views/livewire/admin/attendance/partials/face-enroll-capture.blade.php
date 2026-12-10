<div x-data x-on:face-capture-success.window="$wire.$refresh()">
    <x-face-capture
        mode="enroll"
        :challenge-url="route('admin.employee.face.challenge', ['employee' => $employee])"
        :submit-url="route('admin.employee.face.enroll', ['employee' => $employee])"
        :enabled="$enabled"
    />
</div>
