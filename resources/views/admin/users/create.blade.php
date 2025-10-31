<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New User') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf

                        <!-- Name -->
                        <div class="mb-4">
                            <x-input-label for="name" :value="__('Full Name')" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Role -->
                        <div class="mb-4">
                            <x-input-label for="role" :value="__('Role')" />
                            <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required onchange="toggleRollNumber(this)">
                                <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>Student</option>
                                <option value="teacher" {{ old('role') == 'teacher' ? 'selected' : '' }}>Teacher</option>
                                <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                            </select>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                        </div>

                        <!-- Roll Number (for students) -->
                        <div class="mb-4" id="rollNumberField">
                            <x-input-label for="roll_number" :value="__('Roll Number (Optional)')" />
                            <x-text-input id="roll_number" class="block mt-1 w-full" type="text" name="roll_number" :value="old('roll_number')" placeholder="e.g., 2024001" />
                            <x-input-error :messages="$errors->get('roll_number')" class="mt-2" />
                        </div>

                        <!-- Phone Numbers (for students) - Up to 5 -->
                        <div class="mb-4" id="phoneNumbersField">
                            <x-input-label :value="__('Phone Numbers (Optional - Max 5)')" />
                            <p class="text-sm text-gray-500 mb-3">Add up to 5 phone numbers - All will receive WhatsApp notifications</p>
                            <div id="phoneNumbersContainer" class="space-y-3">
                                <!-- First phone number input -->
                                <div class="phone-number-row flex items-center gap-3">
                                    <div class="flex-1 flex rounded-md shadow-sm">
                                        <span class="inline-flex items-center px-3 rounded-l-md border border-r-0 border-gray-300 bg-gray-50 text-gray-500 text-sm">
                                            +91
                                        </span>
                                        <input type="text" name="phone_numbers[]" 
                                               class="block w-full rounded-none rounded-r-md border-gray-300 focus:border-blue-500 focus:ring-blue-500 phone-input" 
                                               placeholder="8320936486" 
                                               maxlength="10" />
                                    </div>
                                    <button type="button" onclick="removePhoneNumber(this)" class="text-red-600 hover:text-red-800 hidden remove-btn">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <button type="button" onclick="addPhoneNumber()" class="mt-2 text-sm text-blue-600 hover:text-blue-800 flex items-center">
                                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Add Another Number
                            </button>
                            <x-input-error :messages="$errors->get('phone_numbers')" class="mt-2" />
                        </div>

                        <!-- Assign Classes (for students) -->
                        <div class="mb-4" id="classesField">
                            <x-input-label :value="__('Assign to Classes')" />
                            <p class="text-sm text-gray-500 mb-2">Select the classes this student will be enrolled in</p>
                            <div class="space-y-2 max-h-48 overflow-y-auto border border-gray-300 rounded-md p-4">
                                @forelse($classes as $class)
                                    <label class="flex items-center">
                                        <input type="checkbox" name="class_ids[]" value="{{ $class->id }}" class="rounded border-gray-300 text-blue-600 shadow-sm">
                                        <span class="ml-2 text-sm text-gray-900">{{ $class->name }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500">No classes available. <a href="{{ route('admin.classes.create') }}" class="text-blue-600">Create a class first</a></p>
                                @endforelse
                            </div>
                            <x-input-error :messages="$errors->get('class_ids')" class="mt-2" />
                        </div>

                        <!-- Password -->
                        <div class="mb-4">
                            <x-input-label for="password" :value="__('Password')" />
                            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <!-- Confirm Password -->
                        <div class="mb-6">
                            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required />
                        </div>

                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('admin.users.index') }}" class="text-gray-600 hover:text-gray-900">Cancel</a>
                            <x-primary-button>
                                {{ __('Create User') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let phoneNumberCount = 1;
        
        function toggleRollNumber(select) {
            const rollField = document.getElementById('rollNumberField');
            const phoneField = document.getElementById('phoneNumbersField');
            const classesField = document.getElementById('classesField');
            
            if (select.value === 'student') {
                rollField.style.display = 'block';
                phoneField.style.display = 'block';
                classesField.style.display = 'block';
            } else {
                rollField.style.display = 'none';
                phoneField.style.display = 'none';
                classesField.style.display = 'none';
                document.getElementById('roll_number').value = '';
                // Clear all phone inputs
                document.querySelectorAll('input[name="phone_numbers[]"]').forEach(input => input.value = '');
                // Uncheck all class checkboxes
                document.querySelectorAll('input[name="class_ids[]"]').forEach(cb => cb.checked = false);
            }
        }
        
        function addPhoneNumber() {
            if (phoneNumberCount >= 5) {
                alert('Maximum 5 phone numbers allowed');
                return;
            }
            
            const container = document.getElementById('phoneNumbersContainer');
            const newRow = document.createElement('div');
            newRow.className = 'phone-number-row flex items-center gap-3';
            newRow.innerHTML = `
                <div class="flex-1 flex rounded-md shadow-sm">
                    <span class="inline-flex items-center px-3 rounded-l-md border border-r-0 border-gray-300 bg-gray-50 text-gray-500 text-sm">
                        +91
                    </span>
                    <input type="text" name="phone_numbers[]" 
                           class="block w-full rounded-none rounded-r-md border-gray-300 focus:border-blue-500 focus:ring-blue-500 phone-input" 
                           placeholder="8320936486" 
                           maxlength="10" />
                </div>
                <button type="button" onclick="removePhoneNumber(this)" class="text-red-600 hover:text-red-800 remove-btn">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            `;
            container.appendChild(newRow);
            phoneNumberCount++;
            updateRemoveButtons();
        }
        
        function removePhoneNumber(button) {
            const container = document.getElementById('phoneNumbersContainer');
            if (container.children.length > 1) {
                button.closest('.phone-number-row').remove();
                phoneNumberCount--;
                updateRemoveButtons();
            }
        }
        
        function updateRemoveButtons() {
            const container = document.getElementById('phoneNumbersContainer');
            const removeButtons = container.querySelectorAll('.remove-btn');
            removeButtons.forEach(btn => {
                if (container.children.length > 1) {
                    btn.classList.remove('hidden');
                } else {
                    btn.classList.add('hidden');
                }
            });
        }
        
        // Set initial state
        document.addEventListener('DOMContentLoaded', function() {
            toggleRollNumber(document.getElementById('role'));
            updateRemoveButtons();
        });
    </script>
</x-app-layout>

