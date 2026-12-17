import { Brand } from '@/components/brand';
import { FieldError } from '@/components/field-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Form, Head } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

export default function Login({ demo }: { demo: boolean }) {
    return (
        <main className="grid min-h-dvh place-items-center p-5">
            <Head title="Sign in" />
            <div className="w-full max-w-[390px] space-y-7">
                <div className="flex justify-center">
                    <Brand />
                </div>
                <section className="space-y-6 rounded-xl border bg-white p-6 sm:p-8">
                    <h1 className="text-xl font-semibold tracking-tight">
                        Sign in to your workspace
                    </h1>
                    <Form
                        action="/login"
                        method="post"
                        className="space-y-5"
                        resetOnError={['password']}
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="space-y-2">
                                    <label className="block" htmlFor="email">
                                        Email address
                                    </label>
                                    <Input
                                        name="email"
                                        id="email"
                                        required
                                        autoFocus
                                        autoComplete="username"
                                        type="email"
                                        aria-invalid={!!errors.email}
                                    />
                                    <FieldError message={errors.email} />
                                </div>
                                <div className="space-y-2">
                                    <label className="block" htmlFor="password">
                                        Password
                                    </label>
                                    <Input
                                        name="password"
                                        id="password"
                                        required
                                        type="password"
                                        autoComplete="current-password"
                                        aria-invalid={!!errors.password}
                                    />
                                    <FieldError message={errors.password} />
                                </div>
                                <Button disabled={processing} className="h-10 w-full">
                                    {processing ? 'Signing in…' : 'Sign in'} <ArrowRight />
                                </Button>
                            </>
                        )}
                    </Form>
                </section>
                {demo && (
                    <p className="text-center text-xs text-zinc-500">
                        Demo &nbsp;{' '}
                        <code className="text-[11px] sm:text-xs">
                            nayan@payopsdesk.local / password
                        </code>
                    </p>
                )}
            </div>
        </main>
    );
}
