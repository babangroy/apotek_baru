<script setup lang="ts">
import { ChevronsLeft, ChevronsRight } from 'lucide-vue-next';
import {
  Pagination,
  PaginationContent,
  PaginationItem,
  PaginationPrevious,
  PaginationNext,
} from '.';

import { router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
  total: number;
  perPage: number;
  currentPage: number;
  pageName?: string; // nama parameter page, default 'page'
  query?: Record<string, any>; // query tambahan
}>();

const totalPages = computed(() => Math.ceil(props.total / props.perPage));

// Generate pagination numbers
const paginationNumbers = computed(() => {
  const total = totalPages.value;
  const current = props.currentPage;

  if (total <= 5) {
    return Array.from({ length: total }, (_, i) => i + 1);
  }

  let start = current - 2;
  let end = current + 2;

  if (current <= 3) {
    start = 1;
    end = 5;
  } else if (current >= total - 2) {
    start = total - 4;
    end = total;
  }

  return Array.from({ length: end - start + 1 }, (_, i) => start + i);
});

function goToPage(page: number) {
  if (page === props.currentPage) return;

  const pageParam = props.pageName || 'page';

  // Gabungkan query tambahan + page yang diubah
  const query = {
    ...(props.query || {}),
    [pageParam]: page,
  };

  router.get(window.location.pathname, query, {
    preserveState: true,
    replace: true,
  });
}
</script>

<template>
  <Pagination :items-per-page="perPage" :total="total" :default-page="currentPage">
    <PaginationContent>
      <!-- Tombol First -->
      <PaginationItem
        :value="1"
        :disabled="currentPage === 1"
        @click="goToPage(1)"
        class="cursor-pointer"
      >
        <ChevronsLeft />
      </PaginationItem>

      <!-- Previous -->
      <PaginationPrevious
        :disabled="currentPage === 1"
        @click="goToPage(currentPage - 1)"
        class="cursor-pointer"
      />

      <!-- Page Numbers -->
      <PaginationItem
        v-for="page in paginationNumbers"
        :key="page"
        :value="page"
        :is-active="page === currentPage"
        @click="goToPage(page)"
        class="cursor-pointer"
      >
        {{ page }}
      </PaginationItem>

      <!-- Next -->
      <PaginationNext
        :disabled="currentPage === totalPages"
        @click="goToPage(currentPage + 1)"
        class="cursor-pointer"
      />

      <!-- Tombol Last -->
      <PaginationItem
        :value="totalPages"
        :disabled="currentPage === totalPages"
        @click="goToPage(totalPages)"
        class="cursor-pointer"
      >
        <ChevronsRight />
      </PaginationItem>
    </PaginationContent>
  </Pagination>
</template>
