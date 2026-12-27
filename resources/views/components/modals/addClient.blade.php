<x-modal id="addClientModal" title="New Client" subtitle="Fields marked * are required." size="modal-lg" :action="route('clients.store')" submit="Save Client">
    <x-field name="name" label="First name" required />
    <x-field name="lname" label="Last name" required />
    <x-field name="phone" label="Phone number" type="tel" placeholder="e.g. 0712345678" required />
    <x-field name="email" label="Email" type="email" />
    <x-field name="id_no" label="National ID number" required />
    <x-field name="pin_no" label="KRA PIN" />
    <x-field name="dob" label="Date of birth" type="date" required />
    <x-field name="group_id" label="Group" type="select" required>
        <option value="" selected disabled>Select group</option>
        @foreach ($groups as $x)
            <option value="{{ $x->id }}" @selected(old('group_id') == $x->id)>{{ $x->name }}</option>
        @endforeach
    </x-field>
    <x-field name="address" label="Address" required />
    <x-field name="county" label="County" />
    <x-field name="town" label="Town of residence" />
    <x-field name="village" label="Village of residence" />
    <x-field name="place_of_work" label="Place of work" />
    <x-field name="place_of_work_contact" label="Work contact number" />
</x-modal>
