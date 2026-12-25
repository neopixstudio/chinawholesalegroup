<script>
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import BulkBar from '@/components/bulk/BulkBar.vue';
import BulkCheck from '@/components/bulk/BulkCheck.vue';
import {
  Users,
  UserPlus,
  Shield,
  ShieldCheck,
  Search,
  Edit2,
  Trash2,
  CheckCircle,
  XCircle,
  X,
  Lock,
  Mail,
  Phone,
  User,
  Check,
  Sliders,
  ChevronLeft,
  ChevronRight
} from '@lucide/vue';

export default {
  layout: AdminLayout,
  components: {
    BulkBar, BulkCheck, Head,
    Users,
    UserPlus,
    Shield,
    ShieldCheck,
    Search,
    Edit2,
    Trash2,
    CheckCircle,
    XCircle,
    X,
    Lock,
    Mail,
    Phone,
    User,
    Check,
    Sliders,
    ChevronLeft,
    ChevronRight
  },
  props: {
    staff: {
      type: Object,
      required: true
    },
    filters: {
      type: Object,
      default: () => ({ search: '', role: '', status: '' })
    },
    availablePermissions: {
      type: Object,
      required: true
    }
  },
  data() {
    return {
      picked: [],
      searchQuery: this.filters.search || '',
      selectedRole: this.filters.role || '',
      selectedStatus: this.filters.status || '',
      showModal: false,
      editingMember: null,
      searchTimeout: null,
      form: {
        name: '',
        email: '',
        phone: '',
        password: '',
        role: 'staff',
        is_active: true,
        permissions: []
      },
      errors: {},
      isSubmitting: false
    };
  },
  computed: {
    bulkActions() {
      return [
        { name: 'activate', label: 'Activate' },
        { name: 'deactivate', label: 'Deactivate', confirm: 'They will be signed out and cannot sign in.' },
        { name: 'delete', label: 'Delete', danger: true, confirm: 'Delete the selected staff accounts? This cannot be undone.' },
      ];
    },
    csvColumns() {
      return {
        'Name': r => r.name,
        'Email': r => r.email,
        'Phone': r => r.phone,
        'Role': r => r.role,
        'Active': r => (r.is_active ? 'Yes' : 'No'),
      };
    },
    currentAdmin() {
      return this.$page?.props?.auth?.admin;
    },
    permissionKeys() {
      return Object.keys(this.availablePermissions);
    },
    allPermissionsSelected() {
      return this.permissionKeys.length > 0 &&
        this.permissionKeys.every(k => this.form.permissions.includes(k));
    }
  },
  methods: {
    handleSearch() {
      clearTimeout(this.searchTimeout);
      this.searchTimeout = setTimeout(() => {
        this.applyFilters();
      }, 350);
    },
    applyFilters() {
      router.get('/admin/staff', {
        search: this.searchQuery || undefined,
        role: this.selectedRole || undefined,
        status: this.selectedStatus || undefined
      }, {
        preserveState: true,
        replace: true
      });
    },
    resetFilters() {
      this.searchQuery = '';
      this.selectedRole = '';
      this.selectedStatus = '';
      this.applyFilters();
    },
    openCreateModal() {
      this.editingMember = null;
      this.form = {
        name: '',
        email: '',
        phone: '',
        password: '',
        role: 'staff',
        is_active: true,
        permissions: ['dashboard', 'sales', 'catalog']
      };
      this.errors = {};
      this.showModal = true;
    },
    openEditModal(member) {
      this.editingMember = member;
      this.form = {
        name: member.name,
        email: member.email,
        phone: member.phone || '',
        password: '',
        role: member.role || 'staff',
        is_active: Boolean(member.is_active),
        permissions: Array.isArray(member.permissions) ? [...member.permissions] : []
      };
      this.errors = {};
      this.showModal = true;
    },
    closeModal() {
      this.showModal = false;
      this.editingMember = null;
      this.errors = {};
    },
    toggleAllPermissions() {
      if (this.allPermissionsSelected) {
        this.form.permissions = [];
      } else {
        this.form.permissions = [...this.permissionKeys];
      }
    },
    togglePermission(permKey) {
      const idx = this.form.permissions.indexOf(permKey);
      if (idx > -1) {
        this.form.permissions.splice(idx, 1);
      } else {
        this.form.permissions.push(permKey);
      }
    },
    submitForm() {
      this.isSubmitting = true;
      this.errors = {};

      const url = this.editingMember ? `/admin/staff/${this.editingMember.id}` : '/admin/staff';
      const method = this.editingMember ? 'put' : 'post';

      router[method](url, this.form, {
        preserveScroll: true,
        onSuccess: () => {
          this.closeModal();
        },
        onError: (errs) => {
          this.errors = errs;
        },
        onFinish: () => {
          this.isSubmitting = false;
        }
      });
    },
    reloadStaff(page) {
      router.reload({ data: { page }, only: ['staff'] });
    },
    deleteMember(member) {
      if (confirm(`Are you sure you want to delete ${member.name}? This action cannot be undone.`)) {
        router.delete(`/admin/staff/${member.id}`, {
          preserveScroll: true
        });
      }
    }
  }
};
</script>

<template>
  <Head title="Staff & Roles Management" />

  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5">
          <ShieldCheck :size="26" class="text-teal-600" />
          <span>Staff & Permissions</span>
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
          Manage administrative staff accounts, configure granular module permissions, and control dashboard access.
        </p>
      </div>

      <button
        type="button"
        @click="openCreateModal"
        class="inline-flex items-center gap-2 px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-semibold text-sm rounded-xl shadow-sm transition cursor-pointer self-start sm:self-auto"
      >
        <UserPlus :size="16" />
        <span>Add New Staff</span>
      </button>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex-1 relative">
        <input
          v-model="searchQuery"
          @input="handleSearch"
          type="text"
          placeholder="Search by name, email, or phone…"
          class="w-full h-10 pl-10 pr-4 text-sm bg-gray-50 border border-gray-200 rounded-xl outline-none focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 transition"
        />
        <Search :size="16" class="text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        <select
          v-model="selectedRole"
          @change="applyFilters"
          class="h-10 px-3 text-xs sm:text-sm bg-white border border-gray-200 rounded-xl outline-none focus:border-teal-500"
        >
          <option value="">All Roles</option>
          <option value="admin">Admin</option>
          <option value="staff">Staff</option>
        </select>

        <select
          v-model="selectedStatus"
          @change="applyFilters"
          class="h-10 px-3 text-xs sm:text-sm bg-white border border-gray-200 rounded-xl outline-none focus:border-teal-500"
        >
          <option value="">All Statuses</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>

        <button
          v-if="searchQuery || selectedRole || selectedStatus"
          @click="resetFilters"
          type="button"
          class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-800 transition rounded-lg hover:bg-gray-100"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Staff Members Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-gray-50/75 border-b border-gray-100 text-xs font-bold text-gray-500 uppercase tracking-wider">
            <tr>
              <th class="pl-6 pr-1 py-4 w-10"><BulkCheck v-model="picked" :all="staff.data.map(r => r.id)" /></th>
              <th class="px-6 py-4">User</th>
              <th class="px-6 py-4">Role</th>
              <th class="px-6 py-4">Status</th>
              <th class="px-6 py-4">Module Permissions</th>
              <th class="px-6 py-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="member in staff.data" :key="member.id" class="hover:bg-gray-50/50 transition">
              <td class="pl-6 pr-1 py-4" @click.stop><BulkCheck v-model="picked" :id="member.id" /></td>
              <!-- Name & Contact -->
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div
                    class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-white shadow-inner uppercase text-sm shrink-0"
                    :class="member.role === 'admin' ? 'bg-gradient-to-tr from-red-600 to-orange-500' : 'bg-gradient-to-tr from-teal-600 to-emerald-500'"
                  >
                    {{ (member.name || 'U').charAt(0) }}
                  </div>
                  <div>
                    <div class="font-bold text-gray-900 flex items-center gap-1.5">
                      <span>{{ member.name }}</span>
                      <span v-if="currentAdmin && currentAdmin.id === member.id" class="text-[10px] bg-teal-50 text-teal-700 font-semibold px-1.5 py-0.2 rounded border border-teal-200">
                        You
                      </span>
                    </div>
                    <div class="text-xs text-gray-500 flex items-center gap-2 mt-0.5">
                      <span>{{ member.email }}</span>
                      <span v-if="member.phone" class="text-gray-300">•</span>
                      <span v-if="member.phone">{{ member.phone }}</span>
                    </div>
                  </div>
                </div>
              </td>

              <!-- Role Badge -->
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wider"
                  :class="member.role === 'admin' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-blue-50 text-blue-700 border border-blue-200'"
                >
                  <Shield :size="12" />
                  <span>{{ member.role }}</span>
                </span>
              </td>

              <!-- Status -->
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold"
                  :class="member.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200'"
                >
                  <component :is="member.is_active ? CheckCircle : XCircle" :size="13" />
                  <span>{{ member.is_active ? 'Active' : 'Inactive' }}</span>
                </span>
              </td>

              <!-- Permissions -->
              <td class="px-6 py-4 max-w-md">
                <div v-if="member.role === 'admin'" class="text-xs font-semibold text-emerald-700 flex items-center gap-1">
                  <ShieldCheck :size="14" class="text-emerald-600" />
                  <span>Full Administrative Access (All Modules)</span>
                </div>
                <div v-else-if="!member.permissions || member.permissions.length === 0" class="text-xs text-gray-400 italic">
                  No permissions assigned
                </div>
                <div v-else class="flex flex-wrap gap-1">
                  <span
                    v-for="perm in member.permissions.slice(0, 4)"
                    :key="perm"
                    class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[11px] font-medium border border-gray-200 capitalize"
                  >
                    {{ availablePermissions[perm] || perm }}
                  </span>
                  <span
                    v-if="member.permissions.length > 4"
                    class="px-1.5 py-0.5 rounded-md bg-teal-50 text-teal-700 text-[10px] font-bold border border-teal-200"
                  >
                    +{{ member.permissions.length - 4 }} more
                  </span>
                </div>
              </td>

              <!-- Actions -->
              <td class="px-6 py-4 text-right">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    @click="openEditModal(member)"
                    type="button"
                    class="p-2 text-gray-500 hover:text-teal-600 hover:bg-teal-50 rounded-lg transition"
                    title="Edit staff details and permissions"
                  >
                    <Edit2 :size="16" />
                  </button>
                  <button
                    v-if="!currentAdmin || currentAdmin.id !== member.id"
                    @click="deleteMember(member)"
                    type="button"
                    class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                    title="Delete staff member"
                  >
                    <Trash2 :size="16" />
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="staff.data.length === 0">
              <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                <Users :size="36" class="mx-auto mb-2 text-gray-300 stroke-1" />
                <p class="font-medium text-sm">No staff accounts found.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="staff.links && staff.links.length > 3" class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
        <span class="text-xs text-gray-500">
          Showing <span class="font-bold">{{ staff.from || 0 }}</span> to <span class="font-bold">{{ staff.to || 0 }}</span> of <span class="font-bold">{{ staff.total }}</span> members
        </span>
        <div class="flex items-center gap-1">
          <Link
            v-for="(link, lIdx) in staff.links"
            :key="lIdx"
            :href="link.url || '#'"
            v-html="link.label"
            class="px-3 py-1 text-xs rounded-lg font-medium transition"
            :class="[
              link.active ? 'bg-teal-600 text-white font-bold' : 'text-gray-600 hover:bg-gray-200',
              !link.url ? 'opacity-40 pointer-events-none' : ''
            ]"
          />
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
          <div class="flex items-center gap-2.5">
            <div class="p-2 rounded-xl bg-teal-50 text-teal-600 border border-teal-100">
              <UserPlus v-if="!editingMember" :size="20" />
              <Edit2 v-else :size="20" />
            </div>
            <div>
              <h2 class="text-lg font-black text-gray-900 tracking-tight">
                {{ editingMember ? 'Edit Staff Account' : 'Add New Staff Member' }}
              </h2>
              <p class="text-xs text-gray-500">
                {{ editingMember ? 'Update account credentials and module authorizations' : 'Create an administrative or staff login with designated access' }}
              </p>
            </div>
          </div>
          <button @click="closeModal" class="p-1.5 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-100 transition">
            <X :size="18" />
          </button>
        </div>

        <!-- Modal Body Form -->
        <form @submit.prevent="submitForm" class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Name -->
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Full Name <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.name"
                type="text"
                required
                placeholder="e.g. Tariqul Islam"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white"
              />
              <p v-if="errors.name" class="text-xs text-red-500 mt-1 font-medium">{{ errors.name }}</p>
            </div>

            <!-- Email -->
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Email Address <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.email"
                type="email"
                required
                placeholder="staff@chinashoppingbd.com"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white"
              />
              <p v-if="errors.email" class="text-xs text-red-500 mt-1 font-medium">{{ errors.email }}</p>
            </div>

            <!-- Phone -->
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Phone Number
              </label>
              <input
                v-model="form.phone"
                type="text"
                placeholder="+880 1712 345678"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white"
              />
              <p v-if="errors.phone" class="text-xs text-red-500 mt-1 font-medium">{{ errors.phone }}</p>
            </div>

            <!-- Password -->
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Password {{ editingMember ? '(Leave blank to keep current)' : '*' }}
              </label>
              <input
                v-model="form.password"
                type="password"
                :required="!editingMember"
                placeholder="••••••••"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100 bg-white"
              />
              <p v-if="errors.password" class="text-xs text-red-500 mt-1 font-medium">{{ errors.password }}</p>
            </div>
          </div>

          <!-- Role & Status -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Role & Level <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.role"
                class="w-full rounded-xl border border-gray-200 px-3.5 py-2 text-sm outline-none focus:border-teal-500 bg-white"
              >
                <option value="staff">Staff (Restricted by permissions)</option>
                <option value="admin">Admin (Full access to all areas)</option>
              </select>
              <p class="text-[11px] text-gray-400 mt-1">
                {{ form.role === 'admin' ? 'Admins bypass all permission boundaries and have full access.' : 'Staff can only view and manage permitted modules.' }}
              </p>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Account Status
              </label>
              <label class="flex items-center gap-3 cursor-pointer py-2 px-3 rounded-xl border border-gray-200 bg-gray-50/50 mt-0.5">
                <input
                  v-model="form.is_active"
                  type="checkbox"
                  class="h-4 w-4 text-teal-600 rounded border-gray-300 focus:ring-teal-500"
                />
                <span class="text-xs sm:text-sm font-semibold text-gray-800">
                  {{ form.is_active ? 'Active (Permit login)' : 'Suspended / Deactivated' }}
                </span>
              </label>
            </div>
          </div>

          <!-- Permissions Section (Only for Staff role) -->
          <div v-if="form.role === 'staff'" class="space-y-3 pt-3 border-t border-gray-100">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider">
                  Granted Module Permissions ({{ form.permissions.length }} selected)
                </h3>
                <p class="text-[11px] text-gray-400">Select which dashboard sections this staff member can access.</p>
              </div>

              <button
                type="button"
                @click="toggleAllPermissions"
                class="text-xs font-bold text-teal-600 hover:text-teal-700 cursor-pointer"
              >
                {{ allPermissionsSelected ? 'Deselect All' : 'Select All Permissions' }}
              </button>
            </div>

            <!-- Permission Checkbox Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-1 bg-gray-50 rounded-xl border border-gray-200">
              <label
                v-for="(label, key) in availablePermissions"
                :key="key"
                class="flex items-center gap-2.5 p-2 rounded-lg bg-white border border-gray-100 hover:border-teal-200 hover:bg-teal-50/40 cursor-pointer transition select-none"
              >
                <input
                  type="checkbox"
                  :checked="form.permissions.includes(key)"
                  @change="togglePermission(key)"
                  class="h-4 w-4 text-teal-600 rounded border-gray-300 focus:ring-teal-500"
                />
                <span class="text-xs font-semibold text-gray-700 capitalize">{{ label }}</span>
              </label>
            </div>
          </div>

          <!-- Modal Actions Footer -->
          <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
            <button
              type="button"
              @click="closeModal"
              class="px-4 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900 rounded-xl hover:bg-gray-100 transition cursor-pointer"
            >
              Cancel
            </button>
            <button
              type="submit"
              :disabled="isSubmitting"
              class="px-5 py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-sm transition disabled:opacity-50 cursor-pointer flex items-center gap-2"
            >
              <Check :size="15" />
              <span>{{ editingMember ? 'Update Staff Member' : 'Create Staff Account' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <BulkBar v-model="picked" :rows="staff.data" url="/admin/staff/bulk" :actions="bulkActions" :csv="csvColumns" csv-name="staff" :pagination="staff" @done="reloadStaff" />
</template>

