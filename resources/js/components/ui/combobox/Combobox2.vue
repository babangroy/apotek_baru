<script setup lang="ts" generic="T extends Record<string, unknown>">
import { Combobox, ComboboxInput, ComboboxOption, ComboboxOptions, ComboboxButton } from '@headlessui/vue'
import { ChevronsUpDownIcon, CheckIcon } from 'lucide-vue-next'
import { TransitionRoot } from '@headlessui/vue'
import { computed, ref, watch } from 'vue'
import { Label } from '@/components/ui/label'
import { useFloating, offset, flip, autoUpdate } from '@floating-ui/vue'

const props = withDefaults(defineProps<{
  modelValue: T | null
  items: T[]
  placeholder?: string
  displayKey: keyof T
  label?: string
  inputId?: string
  disabled?: boolean
  readonly?: boolean;
}>(), {
  displayKey: 'name' as keyof T,
  inputId: undefined,
})

const reference = ref(null)
const floating = ref(null)

const { floatingStyles } = useFloating(reference, floating, {
  placement: 'bottom-start',
  middleware: [offset(4), flip()],
  whileElementsMounted: autoUpdate,
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: T | null): void
}>()

const query = ref('')
const filteredItems = computed(() => {
  return query.value === ''
    ? props.items
    : props.items.filter((item) => {
        const value = String(item[props.displayKey]).toLowerCase()
        return value.includes(query.value.toLowerCase())
      })
})
watch(
  () => props.modelValue,
  (newVal) => {
    if (newVal === null) {
      query.value = ''
    }
  }
)


function getDisplayValue(item: unknown): string {
  if (typeof item === 'object' && item !== null && props.displayKey in item) {
    return String((item as T)[props.displayKey])
  }
  return ''
}
</script>

<template>
  <div class="flex flex-col gap-2">
    <Label v-if="label" :for="inputId">{{ label }}</Label>

    <Combobox
      :modelValue="modelValue"
      @update:modelValue="emit('update:modelValue', $event)"
      :by="(a: T, b: T) => a?.[props.displayKey] === b?.[props.displayKey]"
    >
      <div class="relative" ref="reference">

        <!-- Input -->
        <div class="relative">
        <ComboboxInput
          :disabled="disabled"
          :readonly="readonly"
          class="dark:border-gray-400 dark:bg-gray-800 file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground  border-input flex h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive"
          :displayValue="getDisplayValue"
          @change="query = $event.target.value"
          :placeholder="placeholder"
          autocomplete="off"
          :id="inputId"
          :name="inputId"
        />


          <ComboboxButton :disabled="disabled" v-if="!readonly" class="absolute inset-y-0 right-0 flex items-center pr-2 cursor-pointer">
            <ChevronsUpDownIcon class="h-4 w-4 text-muted-foreground" />
          </ComboboxButton>
        </div>

        <!-- Options -->
        <TransitionRoot
          leave="transition ease-in duration-100"
          leaveFrom="opacity-100"
          leaveTo="opacity-0"
          @after-leave="query = ''"
        >
          <ComboboxOptions
            ref="floating"
            :style="floatingStyles"
            class="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-md border border-border bg-popover py-1 text-sm text-popover-foreground shadow-md ring-1 ring-black/5 focus:outline-none"
          >
            <div
              v-if="filteredItems.length === 0 && query !== ''"
              class="cursor-default select-none px-4 py-2 text-muted-foreground"
            >
              Tidak ditemukan.
            </div>

            <ComboboxOption
              v-for="item in filteredItems"
              :key="String(item[props.displayKey])"
              :value="item"
              v-slot="{ active, selected: isSelected }"
            >
              <li
                :class="[
                  'relative cursor-default select-none py-2 pl-10 pr-4',
                  active ? 'bg-accent text-accent-foreground' : ''
                ]"
              >
                <span :class="[isSelected ? 'font-medium' : 'font-normal', 'block truncate']">
                  {{ item[props.displayKey] }}
                </span>
                <span
                  v-if="isSelected"
                  class="absolute inset-y-0 left-0 flex items-center pl-3 text-accent-foreground"
                >
                  <CheckIcon class="h-4 w-4" />
                </span>
              </li>
            </ComboboxOption>
          </ComboboxOptions>
        </TransitionRoot>
      </div>
    </Combobox>
  </div>
</template>
