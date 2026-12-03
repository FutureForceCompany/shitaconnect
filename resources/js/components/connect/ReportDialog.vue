<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import NativeSelect from '@/components/connect/NativeSelect.vue';
import TextArea from '@/components/connect/TextArea.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import reports from '@/routes/reports';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    targetType: 'post' | 'comment' | 'member';
    targetId: number;
}>();

// Mirrors App\Enums\ReportReason.
const reasons = [
    {
        value: 'patient_privacy',
        label: 'Atteinte au secret médical / données de patient',
    },
    {
        value: 'misinformation',
        label: 'Information médicale fausse ou dangereuse',
    },
    { value: 'fake_profile', label: 'Faux profil ou usurpation de titre' },
    { value: 'harassment', label: 'Propos injurieux ou harcèlement' },
    { value: 'advertising', label: 'Publicité ou démarchage' },
    { value: 'other', label: 'Autre' },
];

const form = useForm({ reason: '', details: '' });

const submit = () =>
    form
        .transform((data) => ({
            ...data,
            target_type: props.targetType,
            target_id: props.targetId,
        }))
        .post(reports.store().url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                open.value = false;
            },
        });
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>Signaler à l’équipe Shita</DialogTitle>
                    <DialogDescription>
                        Votre signalement est confidentiel : la personne
                        concernée ne saura pas qui l’a envoyé.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="report-reason">Motif</Label>
                    <NativeSelect
                        id="report-reason"
                        v-model="form.reason"
                        :options="reasons"
                        placeholder="Choisir…"
                        required
                    />
                    <InputError :message="form.errors.reason" />
                </div>
                <div class="grid gap-2">
                    <Label for="report-details">Précisions (facultatif)</Label>
                    <TextArea
                        id="report-details"
                        v-model="form.details"
                        rows="3"
                        maxlength="2000"
                    />
                </div>
                <DialogFooter>
                    <Button type="button" variant="ghost" @click="open = false">
                        Annuler
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Envoyer le signalement
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
