import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { uploadChunk, uploadStatus } from '@/routes/admin/materials';

export interface ActiveMaterialUpload {
    materialId: number;
    title: string;
    progress: number;
    phase: 'saving' | 'uploading' | 'processing' | 'done' | 'error';
    message: string;
}

export const CHUNK_SIZE = 1024 * 1024; // 1 MB chunks for production gateway request limits

function getMetaCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function getXsrfCookie(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export function buildAuthHeaders(): Record<string, string> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    const xsrf = getXsrfCookie();
    if (xsrf) {
        headers['X-XSRF-TOKEN'] = xsrf;
    }

    const metaCsrf = getMetaCsrfToken();
    if (metaCsrf) {
        headers['X-CSRF-TOKEN'] = metaCsrf;
    }

    return headers;
}

export function useChunkedMaterialUpload() {
    const activeUpload = ref<ActiveMaterialUpload | null>(null);
    const isUploading = ref(false);

    async function saveAndUpload(options: {
        endpoint: string;
        method: 'POST' | 'PUT';
        title: string;
        metadata: Record<string, string | number | boolean | null>;
        file: File;
        chunkUrl?: (id: number) => string;
        statusUrl?: (id: number) => string;
        reloadOnly?: string[];
        onValidationErrors?: (errors: Record<string, string>) => void;
        onMetadataSaved?: () => void;
    }): Promise<boolean> {
        isUploading.value = true;
        activeUpload.value = {
            materialId: 0,
            title: options.title,
            progress: 0,
            phase: 'saving',
            message: 'Saving material details...',
        };

        try {
            const payload = new FormData();
            if (options.method === 'PUT') {
                payload.append('_method', 'PUT');
            }

            for (const [key, value] of Object.entries(options.metadata)) {
                if (value !== null && value !== undefined) {
                    if (typeof value === 'boolean') {
                        payload.append(key, value ? '1' : '0');
                    } else {
                        payload.append(key, String(value));
                    }
                }
            }
            payload.append('has_pending_file', '1');

            const metaResponse = await fetch(options.endpoint, {
                method: 'POST',
                headers: buildAuthHeaders(),
                credentials: 'same-origin',
                body: payload,
            });

            if (metaResponse.status === 422) {
                const body = (await metaResponse.json()) as { errors?: Record<string, string[] | string> };
                const flat: Record<string, string> = {};
                for (const [key, val] of Object.entries(body.errors ?? {})) {
                    flat[key] = Array.isArray(val) ? val[0] : val;
                }
                options.onValidationErrors?.(flat);
                activeUpload.value = null;
                isUploading.value = false;
                return false;
            }

            if (!metaResponse.ok) {
                throw new Error('Failed to save material details.');
            }

            const saved = (await metaResponse.json()) as { id: number };
            const materialId = saved.id;

            activeUpload.value = {
                materialId,
                title: options.title,
                progress: 0,
                phase: 'uploading',
                message: 'Material saved! Uploading file in chunks in the background...',
            };

            toast.info(`"${options.title}" saved. Uploading attached file in the background — please keep this tab open.`);
            options.onMetadataSaved?.();

            const totalChunks = Math.max(1, Math.ceil(options.file.size / CHUNK_SIZE));
            const uploadId = `${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;

            for (let index = 0; index < totalChunks; index++) {
                const start = index * CHUNK_SIZE;
                const end = Math.min(options.file.size, start + CHUNK_SIZE);
                const chunkBlob = options.file.slice(start, end);

                const chunkForm = new FormData();
                chunkForm.append('upload_id', uploadId);
                chunkForm.append('chunk_index', String(index));
                chunkForm.append('total_chunks', String(totalChunks));
                chunkForm.append('original_name', options.file.name);
                chunkForm.append('chunk', chunkBlob, `${options.file.name}.part${index}`);

                const chunkEndpoint = options.chunkUrl ? options.chunkUrl(materialId) : uploadChunk.url(materialId);
                const chunkRes = await fetch(chunkEndpoint, {
                    method: 'POST',
                    headers: buildAuthHeaders(),
                    credentials: 'same-origin',
                    body: chunkForm,
                });

                if (!chunkRes.ok) {
                    if (chunkRes.status === 413) {
                        throw new Error('Upload rejected by the production server. Please try a smaller file or contact support.');
                    }

                    throw new Error(`Upload failed at chunk ${index + 1} of ${totalChunks}.`);
                }

                const pct = Math.round(((index + 1) / totalChunks) * 100);
                if (activeUpload.value) {
                    activeUpload.value.progress = pct;
                    activeUpload.value.message = `Uploading file (${pct}%) — do not close this tab...`;
                }
            }

            if (activeUpload.value) {
                activeUpload.value.phase = 'processing';
                activeUpload.value.progress = 100;
                activeUpload.value.message = 'Upload complete! Finalizing file on storage in the background...';
            }

            await pollUntilReady(
                materialId,
                options.title,
                options.statusUrl ? options.statusUrl(materialId) : uploadStatus.url(materialId),
                options.reloadOnly ?? ['materials', 'session_overview'],
            );
            return true;
        } catch (err) {
            const message = err instanceof Error ? err.message : 'File upload failed.';
            if (activeUpload.value) {
                activeUpload.value.phase = 'error';
                activeUpload.value.message = message;
            }
            toast.error(message);
            return false;
        } finally {
            isUploading.value = false;
        }
    }

    async function pollUntilReady(
        materialId: number,
        title: string,
        statusEndpoint: string,
        reloadOnly: string[],
    ): Promise<void> {
        for (let attempt = 0; attempt < 180; attempt++) {
            await new Promise((resolve) => setTimeout(resolve, 2000));

            const res = await fetch(statusEndpoint, {
                headers: buildAuthHeaders(),
                credentials: 'same-origin',
            });

            if (!res.ok) {
                continue;
            }

            const data = (await res.json()) as {
                upload_status: string;
                upload_error?: string | null;
            };

            if (data.upload_status === 'ready') {
                if (activeUpload.value) {
                    activeUpload.value.phase = 'done';
                    activeUpload.value.message = `"${title}" is ready!`;
                }
                toast.success(`"${title}" file upload completed!`);
                router.reload({ only: reloadOnly });
                setTimeout(() => {
                    activeUpload.value = null;
                }, 4000);
                return;
            }

            if (data.upload_status === 'failed') {
                throw new Error(data.upload_error || 'Background storage upload failed.');
            }
        }
    }

    return {
        activeUpload,
        isUploading,
        saveAndUpload,
    };
}
