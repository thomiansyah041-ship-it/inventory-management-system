import { type VariantProps, cva } from 'class-variance-authority'

const textareaVariants = cva(
  'flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
)

export interface TextareaProps
  extends /* @vue-ignore */ React.TextareaHTMLAttributes<HTMLTextAreaElement>,
    VariantProps<typeof textareaVariants> {}

const Textarea = defineComponent<TextareaProps>({
  inheritAttrs: false,
  setup(_, { attrs }) {
    return () => h('textarea', {
      class: cn(textareaVariants(), attrs.class),
      ...attrs,
    })
  },
})

export { Textarea, textareaVariants }
