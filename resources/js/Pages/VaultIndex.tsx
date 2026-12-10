import { Head } from '@inertiajs/react';

export default function VaultIndex() {
    return (
        <>
            <Head title="Main Terminal" />
            <div className="min-h-screen flex flex-col items-center justify-center p-6">
                <div className="max-w-2xl w-full border border-red-900/60 bg-neutral-900/80 p-8 rounded">
                    <div className="text-xs text-red-500 tracking-widest uppercase mb-2">
                        [ RSV-OS v4.0 // PUBLIC ACCESS AUTHORIZED ]
                    </div>
                    <h1 className="text-3xl font-bold text-white mb-4">
                        RED STAR VAULT
                    </h1>
                    <p className="text-neutral-400 text-sm leading-relaxed">
                        Archive system online. Awaiting dossier synchronization from <code className="text-red-400">/vault</code> directory...
                    </p>
                </div>
            </div>
        </>
    );
}
